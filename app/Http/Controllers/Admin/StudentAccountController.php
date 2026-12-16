<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AcademicStatus;
use App\Enums\ClaimScheduleStatus;
use App\Enums\PrintJobStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ClaimSchedule;
use App\Models\DataManagementRun;
use App\Models\EnrollmentRecord;
use App\Models\PrintJob;
use App\Models\StudentAccountChange;
use App\Models\StudentAccountSetting;
use App\Models\StudentTypeOption;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Records\RecordsImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentAccountController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly RecordsImportService $importService,
    ) {}

    public function index(Request $request): View
    {
        $role = $request->user()->isAdmin() ? 'admin' : 'registrar';

        // Ensure every registered student account has a student_account_settings row (backfills pre-migration accounts)
        User::query()
            ->where('role', UserRole::Student)
            ->whereNotNull('student_number')
            ->where('student_number', '!=', '')
            ->get(['id', 'student_number'])
            ->each(function (User $u): void {
                $existing = StudentAccountSetting::query()->where('student_number', $u->student_number)->first();
                if ($existing === null) {
                    StudentAccountSetting::query()->create([
                        'student_number' => $u->student_number,
                        'user_id' => $u->id,
                        'academic_status' => AcademicStatus::Enrolled,
                        'expected_graduation_source' => 'tbd',
                    ]);
                } elseif ($existing->user_id === null) {
                    $existing->update(['user_id' => $u->id]);
                }
            });

        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('academic_status', '');
        $typeFilter = (string) $request->query('student_type_code', '');
        $flagFilter = (string) $request->query('identity_flag', '');

        $students = StudentAccountSetting::query()
            ->with('user')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('student_number', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($statusFilter !== '', fn ($q) => $q->where('academic_status', $statusFilter))
            ->when($typeFilter !== '', fn ($q) => $q->where('student_type_code', $typeFilter))
            ->when($flagFilter !== '', fn ($q) => $q->where('identity_flag', $flagFilter))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $numbers = $students->pluck('student_number')->all();
        $recordsByNumber = EnrollmentRecord::query()
            ->whereIn('student_number', $numbers)
            ->get()
            ->keyBy('student_number');

        $applicationsByNumber = Application::query()
            ->whereIn('student_number', $numbers)
            ->latest('id')
            ->get()
            ->unique('student_number')
            ->keyBy('student_number');

        return view('admin.students', [
            'role' => $role,
            'students' => $students,
            'recordsByNumber' => $recordsByNumber,
            'applicationsByNumber' => $applicationsByNumber,
            'studentTypes' => StudentTypeOption::query()->where('group', 'student_type')->orderBy('sort_order')->get(),
            'irregularReasons' => StudentTypeOption::query()->where('group', 'irregular_reason')->orderBy('sort_order')->get(),
            'freshness' => $this->importService->freshnessInfo(),
            'filters' => compact('search', 'statusFilter', 'typeFilter', 'flagFilter'),
        ]);
    }

    public function update(Request $request, StudentAccountSetting $student): RedirectResponse
    {
        $isAdmin = $request->user()->isAdmin();

        $rules = [
            'academic_status' => ['required', 'in:enrolled,graduated,withdrawn,inactive'],
            'status_reason' => ['nullable', 'string', 'max:255'],
            'staff_notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($isAdmin) {
            $rules['student_type_code'] = ['nullable', 'string', 'max:64'];
            $rules['irregular_reason_code'] = ['nullable', 'string', 'max:64'];
            $rules['year_level'] = ['nullable', 'string', 'max:32'];
            $rules['expected_graduation_year'] = ['nullable', 'integer', 'min:2020', 'max:2045'];
        }

        $data = $request->validate($rules);

        $newStatus = AcademicStatus::from($data['academic_status']);
        if ($newStatus !== $student->academic_status && trim((string) ($data['status_reason'] ?? '')) === '') {
            return back()->withErrors(['status_reason' => 'A reason is required when changing academic status.']);
        }

        $changes = [];
        if ($newStatus !== $student->academic_status) {
            $changes[] = ['academic_status', $student->academic_status->value, $newStatus->value];
            $student->academic_status = $newStatus;
            $student->status_changed_at = now();
            $student->status_changed_by = $request->user()->id;
            $student->status_reason = $data['status_reason'];
        }

        if ($isAdmin) {
            foreach (['student_type_code', 'irregular_reason_code', 'year_level'] as $field) {
                $val = $data[$field] ?? null;
                if ((string) $student->{$field} !== (string) $val) {
                    $changes[] = [$field, (string) $student->{$field}, (string) $val];
                    $student->{$field} = $val;
                }
            }
            $gradYear = $data['expected_graduation_year'] ?? null;
            if ((string) $student->expected_graduation_year !== (string) $gradYear) {
                $changes[] = ['expected_graduation_year', (string) $student->expected_graduation_year, (string) $gradYear];
                $student->expected_graduation_year = $gradYear;
                $student->expected_graduation_source = $gradYear !== null ? 'manual' : 'tbd';
            }
        }

        $student->staff_notes = $data['staff_notes'] ?? $student->staff_notes;
        $student->save();

        foreach ($changes as [$field, $old, $new]) {
            StudentAccountChange::query()->create([
                'student_account_setting_id' => $student->id,
                'changed_by' => $request->user()->id,
                'field' => $field,
                'old_value' => $old,
                'new_value' => $new,
                'reason' => $data['status_reason'] ?? null,
            ]);
        }

        $this->activityLogger->log('student_account.updated', $request->user(), $student, [
            'fields' => array_column($changes, 0),
        ]);

        return back()->with('status', "Student account {$student->student_number} updated.");
    }

    public function deactivate(Request $request, StudentAccountSetting $student): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $reason = trim((string) ($data['reason'] ?? '')) ?: 'Deactivated by administrator';

        if ($student->user !== null) {
            $student->user->update(['is_active' => false]);
        }

        $this->activityLogger->log('student_account.deactivated', $request->user(), $student, ['reason' => $reason]);

        return back()->with('status', "Portal sign-in deactivated for {$student->student_number}.");
    }

    public function reactivate(Request $request, StudentAccountSetting $student): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $reason = trim((string) ($data['reason'] ?? '')) ?: 'Reactivated by administrator';

        if ($student->user !== null) {
            $student->user->update(['is_active' => true]);
        }

        $this->activityLogger->log('student_account.reactivated', $request->user(), $student, ['reason' => $reason]);

        return back()->with('status', "Portal sign-in reactivated for {$student->student_number}.");
    }

    public function destroy(Request $request, StudentAccountSetting $student): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
            'typed_confirm' => ['nullable', 'in:DELETE'],
        ]);
        $reason = trim((string) ($data['reason'] ?? '')) ?: 'Moved to Trash by administrator';

        $user = $student->user;
        $hasActiveSchedule = ClaimSchedule::query()
            ->whereHas('application', fn ($q) => $q->where('student_number', $student->student_number))
            ->whereIn('status', [ClaimScheduleStatus::ProvisionalHold->value, ClaimScheduleStatus::Scheduled->value])
            ->exists();
        $hasActivePrintJob = PrintJob::query()
            ->whereHas('application', fn ($q) => $q->where('student_number', $student->student_number))
            ->whereIn('status', [PrintJobStatus::Queued->value, PrintJobStatus::Leased->value, PrintJobStatus::Sent->value])
            ->exists();

        if ($hasActiveSchedule || $hasActivePrintJob) {
            return back()->withErrors([
                'delete' => 'Cannot delete this account while an active claiming schedule or print job is in progress.',
            ]);
        }

        $batchId = (string) Str::uuid();
        $now = now();

        DB::transaction(function () use ($student, $user, $request, $reason, $batchId, $now): void {
            DB::table('student_account_settings')->where('id', $student->id)->update([
                'deleted_at' => $now,
                'deleted_by' => $request->user()->id,
                'deleted_reason' => $reason,
                'trash_batch_id' => $batchId,
            ]);

            if ($user !== null) {
                DB::table('users')->where('id', $user->id)->update([
                    'deleted_at' => $now,
                    'deleted_by' => $request->user()->id,
                    'deleted_reason' => $reason,
                    'trash_batch_id' => $batchId,
                    'is_active' => false,
                ]);

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                }
            }

            DataManagementRun::query()->create([
                'batch_id' => $batchId,
                'actor_id' => $request->user()->id,
                'actor_role' => $request->user()->role?->value ?? 'admin',
                'action' => 'trash',
                'category' => 'accounts',
                'filters_json' => ['student_number' => $student->student_number],
                'impact_counts_json' => [
                    'student_account_settings' => 1,
                    'users' => $user !== null ? 1 : 0,
                ],
                'status' => 'completed',
                'reason' => $reason,
                'started_at' => $now,
                'finished_at' => $now,
                'created_at' => $now,
            ]);

            $this->activityLogger->log('student_account.deleted', $request->user(), null, [
                'student_number' => $student->student_number,
                'batch_id' => $batchId,
                'reason' => $reason,
            ]);
        });

        return back()->with('status', "Account {$student->student_number} was moved to Trash.");
    }
}
