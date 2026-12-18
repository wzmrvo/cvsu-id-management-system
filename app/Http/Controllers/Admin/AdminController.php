<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\DataSubjectRequestStatus;
use App\Enums\UserRole;
use App\Events\StaffAccountReviewed;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\CardTemplate;
use App\Models\ClaimingSlot;
use App\Models\DataManagementRun;
use App\Models\DataSubjectRequest;
use App\Models\NotificationLog;
use App\Models\PrintJob;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ApplicationStatusNotification;
use App\Services\ActivityLogger;
use App\Services\ClaimingCalendarService;
use App\Services\DataManagement\FileStorageMeter;
use App\Services\Notifications\MailConfigGuard;
use App\Services\SystemHealthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function dashboard(SystemHealthService $health, FileStorageMeter $fileMeter): View
    {
        return view('admin.dashboard', [
            'staffCount' => User::query()->whereIn('role', [UserRole::Admin->value, UserRole::Registrar->value])->count(),
            'pendingStaffCount' => User::query()->where('role', UserRole::Registrar->value)->where('approval_status', ApprovalStatus::Pending->value)->count(),
            'recentLogs' => ActivityLog::query()->with('actor')->latest('id')->limit(10)->get(),
            'systemHealth' => $health->summary(),
            'fileStorage' => $fileMeter->summary(),
        ]);
    }

    public function retryFailedJobs(Request $request): RedirectResponse
    {
        Artisan::call('queue:retry', ['id' => ['all']]);
        $this->activityLogger->log('system.failed_jobs_retried', $request->user(), null, [], $request->ip(), $request->userAgent());

        return back()->with('status', 'Queued all failed jobs for retry.');
    }

    public function clearFailedJobs(Request $request): RedirectResponse
    {
        Artisan::call('queue:flush');
        $this->activityLogger->log('system.failed_jobs_cleared', $request->user(), null, [], $request->ip(), $request->userAgent());

        return back()->with('status', 'Cleared failed jobs log.');
    }

    public function users(Request $request): View
    {
        $staff = User::query()
            ->whereIn('role', [UserRole::Admin->value, UserRole::Registrar->value])
            ->where('approval_status', '!=', ApprovalStatus::Pending->value)
            ->orderBy('name')
            ->paginate(20);

        $pendingStaff = User::query()
            ->where('role', UserRole::Registrar->value)
            ->where('approval_status', ApprovalStatus::Pending->value)
            ->orderBy('created_at')
            ->get();

        return view('admin.users', [
            'staff' => $staff,
            'pendingStaff' => $pendingStaff,
        ]);
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', 'in:registrar,admin'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'role' => UserRole::from($data['role']),
            'approval_status' => ApprovalStatus::Approved,
            'is_active' => true,
            'email_verified_at' => now(),
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $this->activityLogger->log('admin.staff_created', $request->user(), $user);

        return redirect()->route('admin.users')->with('status', 'Staff account created.');
    }

    public function approveStaff(Request $request, User $user): RedirectResponse
    {
        if (! $user->isRegistrar()) {
            abort(403);
        }

        $user->update([
            'approval_status' => ApprovalStatus::Approved,
            'is_active' => true,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $this->activityLogger->log('admin.staff_approved', $request->user(), $user);
        StaffAccountReviewed::dispatch($user, true);

        return back()->with('status', "{$user->name} approved as Registrar / ID Personnel.");
    }

    public function toggleStaffActive(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isRegistrar() || $user->isAdmin(), 403);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['staff' => 'You cannot deactivate your own account.']);
        }

        if ($user->is_active && $user->isAdmin()) {
            $otherAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherAdmins === 0) {
                return back()->withErrors(['staff' => 'Cannot deactivate the last active Administrator account.']);
            }
        }

        $nextActive = ! $user->is_active;
        $user->update(['is_active' => $nextActive]);

        if (! $nextActive && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $this->activityLogger->log(
            $nextActive ? 'admin.staff_activated' : 'admin.staff_deactivated',
            $request->user(),
            $user,
        );

        return back()->with('status', "{$user->name} is now ".($nextActive ? 'active' : 'inactive').'.');
    }

    public function destroyStaff(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isRegistrar() || $user->isAdmin(), 403);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['staff' => 'You cannot delete your own account.']);
        }

        if ($user->is_active) {
            return back()->withErrors(['staff' => 'Deactivate this staff account before deleting it.']);
        }

        $batchId = (string) Str::uuid();
        $now = now();

        DB::transaction(function () use ($user, $request, $batchId, $now): void {
            DB::table('users')->where('id', $user->id)->update([
                'deleted_at' => $now,
                'deleted_by' => $request->user()->id,
                'deleted_reason' => 'Inactive staff account deleted by admin',
                'trash_batch_id' => $batchId,
            ]);

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            DataManagementRun::query()->create([
                'batch_id' => $batchId,
                'actor_id' => $request->user()->id,
                'actor_role' => $request->user()->role?->value ?? 'admin',
                'action' => 'trash',
                'category' => 'accounts',
                'filters_json' => ['user_id' => $user->id],
                'impact_counts_json' => ['users' => 1],
                'status' => 'completed',
                'reason' => 'Inactive staff account deleted by admin',
                'started_at' => $now,
                'finished_at' => $now,
                'created_at' => $now,
            ]);

            $this->activityLogger->log('admin.staff_deleted', $request->user(), null, [
                'email' => $user->email,
                'batch_id' => $batchId,
            ]);
        });

        return back()->with('status', "Inactive staff account {$user->email} moved to Trash.");
    }

    public function declineStaff(Request $request, User $user): RedirectResponse
    {
        if (! $user->isRegistrar()) {
            abort(403);
        }

        $user->update([
            'approval_status' => ApprovalStatus::Declined,
            'is_active' => false,
        ]);

        $this->activityLogger->log('admin.staff_declined', $request->user(), $user);
        StaffAccountReviewed::dispatch($user, false);

        return back()->with('status', "{$user->name} request declined.");
    }

    public function deactivateStudent(Request $request, User $user): RedirectResponse
    {
        if (! $user->isStudent()) {
            abort(403);
        }

        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $user->update(['is_active' => false]);
        $this->activityLogger->log('admin.student_deactivated', $request->user(), $user, [
            'reason' => $data['reason'],
        ]);

        return back()->with('status', 'Student account deactivated and logged.');
    }

    public function reports(Request $request): View
    {
        return view('admin.reports', [
            'totalApplications' => Application::query()->count(),
            'spoiledCount' => PrintJob::query()->where('status', 'spoiled')->count(),
            'reprintCount' => PrintJob::query()->whereNotNull('reprint_reason')->count(),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->activityLogger->log('admin.report_exported', $request->user());

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="cvsu-id-report-'.now()->format('Ymd-His').'.csv"',
        ];

        return response()->stream(function (): void {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['Public ID', 'Student Number', 'Program', 'Type', 'Status', 'Submitted At']);

            Application::query()->orderBy('id')->chunk(200, function ($rows) use ($out): void {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $this->escapeCsv($row->public_id),
                        $this->escapeCsv($row->student_number),
                        $this->escapeCsv($row->program),
                        $this->escapeCsv($row->type->value),
                        $this->escapeCsv($row->status->value),
                        $this->escapeCsv((string) $row->submitted_at),
                    ]);
                }
            });

            fclose($out);
        }, 200, $headers);
    }

    public function activity(Request $request): View
    {
        $query = ActivityLog::query()->with('actor')->latest('id');

        if ($action = trim($request->string('action')->toString())) {
            $query->where('action', 'like', "%{$action}%");
        }

        return view('admin.activity', [
            'logs' => $query->paginate(30)->withQueryString(),
            'chainValid' => $this->activityLogger->verifyChain(),
        ]);
    }

    public function settings(): View
    {
        return view('admin.settings', [
            'slotCapacity' => Setting::getValue('slot_capacity', ['am_limit' => 60, 'pm_limit' => 60]),
            'corRequired' => Setting::getValue('cor_required', ['enabled' => false]),
            'signatory' => Setting::getValue('registrar_signatory', ['name' => 'EDWINA O. RODEROS, RPm', 'title' => 'University Registrar']),
            'mailSettings' => Setting::getValue('mail_settings', [
                'sender_name' => (string) config('mail.from.name', 'CvSU ID Portal'),
                'reply_to' => '',
                'max_per_minute' => 20,
                'max_per_day' => 1500,
                'reminder_lead_days' => 1,
            ]),
            'mailDevRedirect' => Setting::getValue('mail_dev_redirect', ['email' => '']),
            'mailOptionalToggles' => Setting::getValue('mail_optional_toggles', [
                'claiming_reminder' => true,
                'id_ready' => true,
            ]),
            'activeTemplate' => CardTemplate::query()->where('is_active', true)->latest('version')->first(),
            'slots' => ClaimingSlot::query()->orderBy('slot_date')->orderBy('starts_at')->get(),
        ]);
    }

    public function notifications(Request $request): View
    {
        $query = NotificationLog::query()->with(['user', 'application'])->latest('id');

        if ($status = trim($request->string('status')->toString())) {
            $query->where('status', $status);
        }

        if ($template = trim($request->string('template')->toString())) {
            $query->where('template', 'like', "%{$template}%");
        }

        if ($date = trim($request->string('date')->toString())) {
            $query->whereDate('created_at', $date);
        }

        $counts = NotificationLog::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $this->activityLogger->log('admin.notifications_viewed', $request->user());

        return view('admin.notifications', [
            'logs' => $query->paginate(30)->withQueryString(),
            'counts' => $counts,
        ]);
    }

    public function retryNotification(Request $request, NotificationLog $log): RedirectResponse
    {
        $user = $log->user;
        if ($user === null || $user->email_bounced_at !== null) {
            return back()->withErrors(['retry' => 'Cannot retry email for a bounced or missing user address.']);
        }

        $log->update([
            'status' => 'queued',
            'error' => null,
        ]);

        $user->notify(new ApplicationStatusNotification(
            logId: $log->id,
            eventKey: $log->template,
            applicationId: $log->application_id,
            context: ['action_path' => '/student/status'],
            highPriority: true,
            sendMail: true,
        ));

        $this->activityLogger->log('admin.notification_retried', $request->user(), $log->application, [
            'notification_log_id' => $log->id,
        ]);

        return back()->with('status', 'Notification re-queued for delivery.');
    }

    public function markNotificationInvalid(Request $request, NotificationLog $log): RedirectResponse
    {
        $log->update([
            'status' => 'bounced',
            'bounced_at' => now(),
            'error' => 'Marked invalid by administrator.',
        ]);

        if ($log->user !== null) {
            $log->user->update(['email_bounced_at' => now()]);
        }

        $this->activityLogger->log('admin.notification_marked_invalid', $request->user(), $log->user, [
            'notification_log_id' => $log->id,
        ]);

        return back()->with('status', 'Address flagged as invalid/bounced.');
    }

    public function destroyNotification(Request $request, NotificationLog $log): RedirectResponse
    {
        $batchId = (string) Str::uuid();
        $now = now();

        DB::transaction(function () use ($log, $request, $batchId, $now): void {
            DB::table('notification_logs')->where('id', $log->id)->update([
                'deleted_at' => $now,
                'deleted_by' => $request->user()->id,
                'deleted_reason' => 'Deleted from notification delivery log',
                'trash_batch_id' => $batchId,
            ]);

            DataManagementRun::query()->create([
                'batch_id' => $batchId,
                'actor_id' => $request->user()->id,
                'actor_role' => $request->user()->role?->value ?? 'admin',
                'action' => 'trash',
                'category' => 'notifications',
                'filters_json' => ['notification_log_id' => $log->id],
                'impact_counts_json' => ['notification_logs' => 1],
                'status' => 'completed',
                'reason' => 'Deleted from notification delivery log',
                'started_at' => $now,
                'finished_at' => $now,
                'created_at' => $now,
            ]);

            $this->activityLogger->log('admin.notification_deleted', $request->user(), null, [
                'notification_log_id' => $log->id,
                'batch_id' => $batchId,
            ]);
        });

        return back()->with('status', 'Notification log moved to Trash.');
    }

    public function sendTestEmail(Request $request, MailConfigGuard $guard): RedirectResponse
    {
        $admin = $request->user();

        Mail::raw(
            'This is a fixed non-personal test message from the CvSU Student ID Portal.',
            function ($message) use ($admin, $guard): void {
                $message->to($admin->email)
                    ->from((string) config('mail.from.address', 'noreply@cvsu.edu.ph'), $guard->senderName())
                    ->subject('CvSU ID Portal: Test Email Delivery');
            },
        );

        $this->activityLogger->log('admin.test_email_sent', $admin);

        return back()->with('status', "Test email dispatched to {$admin->email} (transport: ".config('mail.default').').');
    }

    public function privacyRequests(): View
    {
        return view('admin.privacy-requests', [
            'requests' => DataSubjectRequest::query()->with('user')->latest('id')->paginate(20),
        ]);
    }

    public function decidePrivacyRequest(Request $request, DataSubjectRequest $dsr): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:received,in_review,completed,declined'],
            'decision_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = DataSubjectRequestStatus::from($data['status']);
        $dsr->update([
            'status' => $status,
            'decided_by' => $request->user()->id,
            'decision_note' => $data['decision_note'] ?? null,
            'closed_at' => in_array($status, [DataSubjectRequestStatus::Completed, DataSubjectRequestStatus::Declined], true) ? now() : null,
        ]);

        $this->activityLogger->log('dsr.decided', $request->user(), $dsr, [
            'status' => $status->value,
        ], $request->ip(), $request->userAgent());

        return back()->with('status', "Privacy request {$dsr->public_id} updated to {$status->label()}.");
    }

    public function updateCalendarDate(Request $request, ClaimingCalendarService $calendar): RedirectResponse
    {
        $data = $request->validate([
            'slot_date' => ['nullable', 'required_without:slot_dates', 'date'],
            'slot_dates' => ['nullable', 'required_without:slot_date', 'array', 'min:1', 'max:62'],
            'slot_dates.*' => ['required', 'date'],
            'mode' => ['required', 'in:all_day,am_only,pm_only,custom,unavailable'],
            'blocked_reason' => ['nullable', 'string', 'max:180'],
            'custom_label' => ['nullable', 'string', 'max:32'],
            'custom_starts_at' => ['nullable', 'required_if:mode,custom', 'date_format:H:i'],
            'custom_ends_at' => ['nullable', 'required_if:mode,custom', 'date_format:H:i', 'after:custom_starts_at'],
            'custom_capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $dates = ! empty($data['slot_dates']) ? $data['slot_dates'] : [$data['slot_date']];
        $count = $calendar->updateDates($dates, $data['mode'], $request->user(), $data);

        $statusMessage = $count === 1
            ? "Claiming calendar updated for {$dates[0]}."
            : "Claiming calendar updated for {$count} dates ({$calendar->modeLabel($data['mode'])}).";

        return back()->with('status', $statusMessage);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'am_limit' => ['required', 'integer', 'min:1', 'max:500'],
            'pm_limit' => ['required', 'integer', 'min:1', 'max:500'],
            'reschedule_limit' => ['required', 'integer', 'min:0', 'max:10'],
            'cor_required' => ['nullable', 'boolean'],
            'signatory_name' => ['required', 'string', 'max:120'],
            'signatory_title' => ['required', 'string', 'max:120'],
            'signatory_signature_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'signatory_signature_data' => ['nullable', 'string'],
            'mail_sender_name' => ['nullable', 'string', 'max:120'],
            'mail_reply_to' => ['nullable', 'email', 'max:150'],
            'mail_max_per_minute' => ['nullable', 'integer', 'min:1', 'max:120'],
            'mail_max_per_day' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'mail_reminder_lead_days' => ['nullable', 'integer', 'min:1', 'max:7'],
            'mail_dev_redirect' => ['nullable', 'email', 'max:150'],
            'toggle_claiming_reminder' => ['nullable', 'boolean'],
            'toggle_id_ready' => ['nullable', 'boolean'],
        ]);

        Setting::query()->updateOrCreate(['key' => 'slot_capacity'], [
            'value' => [
                'am_limit' => (int) $data['am_limit'],
                'pm_limit' => (int) $data['pm_limit'],
                'daily_capacity' => (int) $data['am_limit'] + (int) $data['pm_limit'],
                'configurable' => true,
            ],
            'updated_by' => $request->user()->id,
        ]);

        Setting::query()->updateOrCreate(['key' => 'reschedule_limit'], [
            'value' => ['value' => (int) $data['reschedule_limit']],
            'updated_by' => $request->user()->id,
        ]);

        Setting::query()->updateOrCreate(['key' => 'cor_required'], [
            'value' => ['enabled' => (bool) ($data['cor_required'] ?? false)],
            'updated_by' => $request->user()->id,
        ]);

        $existingSig = Setting::getValue('registrar_signatory', []);
        $sigPath = $existingSig['signature_path'] ?? null;
        $sigDataUri = $existingSig['signature_data_uri'] ?? null;

        if ($request->hasFile('signatory_signature_file')) {
            $uploaded = $request->file('signatory_signature_file');
            $ext = strtolower($uploaded->getClientOriginalExtension() ?: 'png');
            $sigPath = $uploaded->storeAs('private/signatories', "registrar-signature.{$ext}", 'local');
            $rawBytes = @file_get_contents($uploaded->getRealPath());
            if ($rawBytes !== false && $rawBytes !== '') {
                $mime = $uploaded->getMimeType() ?: ($ext === 'jpg' ? 'image/jpeg' : 'image/png');
                $sigDataUri = 'data:'.$mime.';base64,'.base64_encode($rawBytes);
            }
        } elseif (! empty($data['signatory_signature_data']) && preg_match('/^data:image\/(png|jpeg|jpg);base64,(.+)$/', (string) $data['signatory_signature_data'], $m)) {
            $binary = base64_decode($m[2], true);
            if ($binary !== false) {
                $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
                $sigPath = "private/signatories/registrar-signature.{$ext}";
                Storage::disk('local')->put($sigPath, $binary);
                $sigDataUri = (string) $data['signatory_signature_data'];
            }
        }

        Setting::query()->updateOrCreate(['key' => 'registrar_signatory'], [
            'value' => [
                'name' => $data['signatory_name'],
                'title' => $data['signatory_title'],
                'signature_path' => $sigPath,
                'signature_data_uri' => $sigDataUri,
            ],
            'updated_by' => $request->user()->id,
        ]);

        Setting::query()->updateOrCreate(['key' => 'mail_settings'], [
            'value' => [
                'sender_name' => trim((string) ($data['mail_sender_name'] ?? '')) ?: 'CvSU ID Portal',
                'reply_to' => trim((string) ($data['mail_reply_to'] ?? '')),
                'max_per_minute' => (int) ($data['mail_max_per_minute'] ?? 20),
                'max_per_day' => (int) ($data['mail_max_per_day'] ?? 1500),
                'reminder_lead_days' => (int) ($data['mail_reminder_lead_days'] ?? 1),
            ],
            'updated_by' => $request->user()->id,
        ]);

        Setting::query()->updateOrCreate(['key' => 'mail_dev_redirect'], [
            'value' => ['email' => trim((string) ($data['mail_dev_redirect'] ?? ''))],
            'updated_by' => $request->user()->id,
        ]);

        Setting::query()->updateOrCreate(['key' => 'mail_optional_toggles'], [
            'value' => [
                'claiming_reminder' => (bool) ($data['toggle_claiming_reminder'] ?? false),
                'id_ready' => (bool) ($data['toggle_id_ready'] ?? false),
            ],
            'updated_by' => $request->user()->id,
        ]);

        $this->activityLogger->log('admin.settings_updated', $request->user());

        return back()->with('status', 'System settings updated.');
    }

    public function signatorySignature(): StreamedResponse|Response
    {
        $sig = Setting::getValue('registrar_signatory', []);
        $path = $sig['signature_path'] ?? null;

        if ($path && Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }

        if (! empty($sig['signature_data_uri']) && preg_match('/^data:(image\/(?:png|jpeg|jpg));base64,(.+)$/', (string) $sig['signature_data_uri'], $m)) {
            $binary = base64_decode($m[2], true);
            if ($binary !== false) {
                return response($binary, 200, ['Content-Type' => $m[1]]);
            }
        }

        abort(404);
    }

    private function escapeCsv(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
