<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\EnrollmentRecord;
use App\Models\StudentAccountChange;
use App\Models\StudentAccountSetting;
use App\Models\StudentTypeOption;
use App\Notifications\StudentTypeDecisionNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentTypeController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function index(): View
    {
        $queue = StudentAccountSetting::query()
            ->with('user')
            ->where(function ($q): void {
                $q->where('student_type_code', 'irregular')
                    ->orWhereIn('declared_reason_code', ['shiftee', 'transferee', 'returning_after_stop', 'not_sure'])
                    ->orWhere('identity_flag', 'type_mismatch')
                    ->orWhereIn('type_confirmation_status', ['pending', 'proof_requested']);
            })
            ->orderByRaw('CASE WHEN type_confirmed_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('updated_at')
            ->paginate(25);

        $recordsByNumber = EnrollmentRecord::query()
            ->whereIn('student_number', $queue->pluck('student_number')->all())
            ->get(['student_number', 'last_name', 'first_name', 'program', 'year_level'])
            ->keyBy('student_number');

        return view('registrar.student-types', [
            'queue' => $queue,
            'recordsByNumber' => $recordsByNumber,
            'studentTypes' => StudentTypeOption::query()->where('group', 'student_type')->where('is_active', true)->orderBy('sort_order')->get(),
            'irregularReasons' => StudentTypeOption::query()->where('group', 'irregular_reason')->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function decide(Request $request, StudentAccountSetting $student): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:confirm,change,request_proof,reject'],
            'student_type_code' => ['nullable', 'string', 'max:64'],
            'irregular_reason_code' => ['nullable', 'string', 'max:64'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $decision = $data['decision'];
        if (in_array($decision, ['request_proof', 'reject'], true) && trim((string) ($data['remarks'] ?? '')) === '') {
            return back()->withErrors(['remarks' => 'Remarks are required when requesting proof or rejecting.']);
        }

        $oldType = (string) $student->student_type_code;
        $oldReason = (string) $student->irregular_reason_code;

        if ($decision === 'change') {
            $newType = (string) ($data['student_type_code'] ?? $oldType);
            $newReason = $newType === 'irregular' ? ($data['irregular_reason_code'] ?? null) : null;

            $student->student_type_code = $newType;
            $student->irregular_reason_code = $newReason;
            $student->type_confirmation_status = 'confirmed';
            $student->type_confirmed_at = now();
            $student->type_confirmed_by = $request->user()->id;
            $student->type_confirmation_remarks = $data['remarks'] ?? null;
            $student->save();

            StudentAccountChange::query()->create([
                'student_account_setting_id' => $student->id,
                'changed_by' => $request->user()->id,
                'field' => 'student_type_code',
                'old_value' => $oldType.($oldReason !== '' ? ":{$oldReason}" : ''),
                'new_value' => $newType.($newReason ? ":{$newReason}" : ''),
                'reason' => 'Registrar type update',
                'created_at' => now(),
            ]);

            $this->activityLogger->log('student.type_changed', $request->user(), $student->user, [
                'old' => $oldType,
                'new' => $newType,
                'reason_code' => $newReason,
            ], $request->ip(), $request->userAgent());
        } elseif ($decision === 'confirm') {
            $student->type_confirmation_status = 'confirmed';
            $student->type_confirmed_at = now();
            $student->type_confirmed_by = $request->user()->id;
            $student->type_confirmation_remarks = $data['remarks'] ?? null;
            $student->save();

            $this->activityLogger->log('student.type_confirmed', $request->user(), $student->user, [
                'old' => $oldType,
                'new' => $oldType,
                'reason_code' => $student->irregular_reason_code,
            ], $request->ip(), $request->userAgent());
        } else {
            $student->type_confirmation_status = $decision === 'request_proof' ? 'proof_requested' : 'rejected';
            $student->type_confirmed_at = null;
            $student->type_confirmed_by = $request->user()->id;
            $student->type_confirmation_remarks = $data['remarks'];
            $student->save();

            $this->activityLogger->log('student.type_changed', $request->user(), $student->user, [
                'old' => $oldType,
                'new' => $student->type_confirmation_status,
                'reason_code' => $student->irregular_reason_code,
            ], $request->ip(), $request->userAgent());
        }

        if ($student->user !== null) {
            $student->user->notify(new StudentTypeDecisionNotification(
                decision: $decision,
                studentTypeCode: (string) $student->student_type_code,
                irregularReasonCode: $student->irregular_reason_code,
                remarks: $student->type_confirmation_remarks,
            ));
        }

        return back()->with('status', 'Student classification decision saved and student notified.');
    }
}
