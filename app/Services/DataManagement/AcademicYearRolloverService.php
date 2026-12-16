<?php

namespace App\Services\DataManagement;

use App\Enums\AcademicStatus;
use App\Enums\ApplicationStatus;
use App\Enums\PrintJobStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DataManagementRun;
use App\Models\EnrollmentImport;
use App\Models\Message;
use App\Models\NotificationLog;
use App\Models\PrintJob;
use App\Models\StudentAccountSetting;
use App\Models\User;
use App\Services\AcademicTermService;
use App\Services\ActivityLogger;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AcademicYearRolloverService
{
    public function __construct(
        private readonly AcademicTermService $termService,
        private readonly ArchiveExportService $archiveExport,
        private readonly ActivityLogMaintenance $activityMaintenance,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Read-only preview of counts, blockers, and keepers for closing an Academic Year (no PII).
     *
     * @return array<string, mixed>
     */
    public function preview(string $closingYear, ?User $actor = null): array
    {
        $this->termService->validateTerm($closingYear, '1st');

        $appBase = Application::query()->where('academic_year', $closingYear)->whereNull('deleted_at');

        $byStatus = (clone $appBase)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($v): int => (int) $v)
            ->all();

        $claimedApps = (clone $appBase)->where('status', ApplicationStatus::Claimed->value)->count();
        $unclaimedApps = (clone $appBase)->where('status', '!=', ApplicationStatus::Claimed->value)->count();
        $appIds = (clone $appBase)->pluck('id')->all();

        $printJobsCount = empty($appIds) ? 0 : PrintJob::query()->whereIn('application_id', $appIds)->count();
        $docsCount = empty($appIds) ? 0 : ApplicationDocument::query()->whereIn('application_id', $appIds)->whereNull('deleted_at')->count();
        $docsBytes = empty($appIds) ? 0 : (int) ApplicationDocument::query()->whereIn('application_id', $appIds)->whereNull('deleted_at')->sum('size_bytes');

        $blockerScheduledApproved = (clone $appBase)->whereIn('status', [
            ApplicationStatus::Approved->value,
            ApplicationStatus::Scheduled->value,
        ])->count();

        $blockerOpenPrintJobs = empty($appIds) ? 0 : PrintJob::query()
            ->whereIn('application_id', $appIds)
            ->whereIn('status', [
                PrintJobStatus::Queued->value,
                PrintJobStatus::Leased->value,
                PrintJobStatus::Sent->value,
            ])
            ->count();

        $blockerPendingIrregular = StudentAccountSetting::query()
            ->where('student_type_code', 'irregular')
            ->whereNull('type_confirmed_at')
            ->count();

        $graduatedAccounts = StudentAccountSetting::query()
            ->where('academic_status', AcademicStatus::Graduated->value)
            ->count();

        $activeAccounts = User::query()
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->count();

        $yearStart = substr($closingYear, 0, 4).'-01-01 00:00:00';
        $messagesCount = Schema::hasTable('messages')
            ? Message::query()->whereNull('deleted_at')->where('created_at', '<', now())->count()
            : 0;
        $notificationsCount = Schema::hasTable('notification_logs')
            ? NotificationLog::query()->whereNull('deleted_at')->count()
            : 0;
        $importsCount = Schema::hasTable('enrollment_imports')
            ? EnrollmentImport::query()->count()
            : 0;
        $activityCount = ActivityLog::query()->where('occurred_at', '<', now())->count();

        $result = [
            'closing_year' => $closingYear,
            'current_term' => $this->termService->current(),
            'applications_by_status' => $byStatus,
            'claimed_applications' => $claimedApps,
            'unclaimed_applications' => $unclaimedApps,
            'print_jobs' => $printJobsCount,
            'documents_count' => $docsCount,
            'documents_mb' => round($docsBytes / (1024 * 1024), 2),
            'messages' => $messagesCount,
            'notifications' => $notificationsCount,
            'enrollment_imports' => $importsCount,
            'activity_logs' => $activityCount,
            'graduated_accounts' => $graduatedAccounts,
            'active_accounts' => $activeAccounts,
            'blockers' => [
                'scheduled_or_approved' => $blockerScheduledApproved,
                'open_print_jobs' => $blockerOpenPrintJobs,
                'pending_irregular' => $blockerPendingIrregular,
            ],
            'keepers' => [
                'audit_chain_checkpoint' => ActivityLog::query()->count(),
                'year_start' => $yearStart,
            ],
        ];

        if ($actor !== null) {
            $this->activityLogger->log('ay.rollover_previewed', $actor, null, [
                'closing_year' => $closingYear,
                'claimed' => $claimedApps,
                'unclaimed' => $unclaimedApps,
                'blockers' => $result['blockers'],
            ]);
        }

        return $result;
    }

    /**
     * Mandatory archive export prior to executing AY rollover.
     *
     * @return array{run_id: int, batch_id: string, path: string, sha256: string, size_bytes: int, rows: int}
     */
    public function exportArchive(string $closingYear, int $actorId): array
    {
        $this->termService->validateTerm($closingYear, '1st');

        $batchId = (string) Str::uuid();
        $claimedIds = Application::query()
            ->where('academic_year', $closingYear)
            ->where('status', ApplicationStatus::Claimed->value)
            ->pluck('id')
            ->all();

        $archive = $this->archiveExport->exportTableRows(
            batchId: $batchId,
            category: 'ay-rollover-'.$closingYear,
            table: 'applications',
            ids: $claimedIds,
        );

        $fullPath = Storage::disk('local')->path($archive['path']);
        $sizeBytes = is_file($fullPath) ? (int) filesize($fullPath) : 0;

        $run = DataManagementRun::query()->create([
            'batch_id' => $batchId,
            'category' => 'ay_rollover',
            'action' => 'rollover_archive',
            'actor_id' => $actorId,
            'actor_role' => 'admin',
            'reason' => "Mandatory archive for AY {$closingYear} rollover",
            'status' => 'completed',
            'matched_count' => $archive['rows'],
            'affected_count' => $archive['rows'],
            'archive_path' => $archive['path'],
            'archive_sha256' => $archive['sha256'],
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        return [
            'run_id' => $run->id,
            'batch_id' => $batchId,
            'path' => $archive['path'],
            'sha256' => $archive['sha256'],
            'size_bytes' => $sizeBytes,
            'rows' => $archive['rows'],
        ];
    }

    /**
     * Execute (or dry-run) AY rollover: move selected categories to Trash, preserve blockers & hash-chain, open new AY.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function execute(array $options, User $actor): array
    {
        $closingYear = trim((string) ($options['closing_year'] ?? ''));
        $newYear = trim((string) ($options['new_year'] ?? ''));
        $newSemester = trim((string) ($options['new_semester'] ?? '1st'));
        $dryRun = (bool) ($options['dry_run'] ?? false);
        $carryOverUnclaimed = (bool) ($options['carry_over_unclaimed'] ?? true);
        $categories = array_values((array) ($options['categories'] ?? []));

        $this->termService->validateTerm($closingYear, '1st');
        $this->termService->validateTerm($newYear, $newSemester);

        if (! $dryRun) {
            $expectedPhrase = 'CLOSE '.$closingYear;
            if (trim((string) ($options['confirmation_phrase'] ?? '')) !== $expectedPhrase) {
                throw new DomainException("Confirmation phrase must match \"{$expectedPhrase}\".");
            }

            if (! Hash::check((string) ($options['password'] ?? ''), (string) $actor->password)) {
                throw new DomainException('Your password is incorrect.');
            }

            $archiveRunId = (int) ($options['archive_run_id'] ?? 0);
            $archiveRun = DataManagementRun::query()
                ->where('id', $archiveRunId)
                ->where('action', 'rollover_archive')
                ->whereNotNull('archive_sha256')
                ->first();

            if ($archiveRun === null) {
                throw new DomainException('A verified archive export is required before executing rollover.');
            }
        }

        $batchId = (string) Str::uuid();
        $reason = "AY {$closingYear} rollover";
        $counts = [
            'claimed_applications' => 0,
            'claimed_documents' => 0,
            'graduated_accounts' => 0,
            'old_messages' => 0,
            'old_notifications' => 0,
            'old_imports' => 0,
            'old_activity_logs' => 0,
            'carried_over_unclaimed' => 0,
        ];

        $this->activityLogger->log('ay.rollover_started', $actor, null, [
            'closing_year' => $closingYear,
            'new_year' => $newYear,
            'new_semester' => $newSemester,
            'dry_run' => $dryRun,
            'categories' => $categories,
        ]);

        if ($dryRun) {
            if (in_array('claimed_applications', $categories, true)) {
                $claimedIds = Application::query()
                    ->where('academic_year', $closingYear)
                    ->where('status', ApplicationStatus::Claimed->value)
                    ->whereNull('deleted_at')
                    ->pluck('id')
                    ->all();
                $counts['claimed_applications'] = count($claimedIds);
                $counts['claimed_documents'] = empty($claimedIds) ? 0 : ApplicationDocument::query()->whereIn('application_id', $claimedIds)->whereNull('deleted_at')->count();
            }
            if (in_array('graduated_accounts', $categories, true)) {
                $gradNums = StudentAccountSetting::query()->where('academic_status', AcademicStatus::Graduated->value)->pluck('student_number')->all();
                $counts['graduated_accounts'] = empty($gradNums) ? 0 : User::query()->whereIn('student_number', $gradNums)->whereNull('deleted_at')->count();
            }
            if ($carryOverUnclaimed) {
                $counts['carried_over_unclaimed'] = Application::query()
                    ->where('academic_year', $closingYear)
                    ->where('status', '!=', ApplicationStatus::Claimed->value)
                    ->whereNull('deleted_at')
                    ->count();
            }

            return ['dry_run' => true, 'batch_id' => $batchId, 'counts' => $counts];
        }

        if (in_array('claimed_applications', $categories, true)) {
            DB::transaction(function () use ($closingYear, $actor, $batchId, $reason, &$counts): void {
                $claimedIds = Application::query()
                    ->where('academic_year', $closingYear)
                    ->where('status', ApplicationStatus::Claimed->value)
                    ->whereNull('deleted_at')
                    ->pluck('id')
                    ->all();

                if (! empty($claimedIds)) {
                    $counts['claimed_applications'] = DB::table('applications')
                        ->whereIn('id', $claimedIds)
                        ->update([
                            'deleted_at' => now(),
                            'trash_batch_id' => $batchId,
                            'deleted_by' => $actor->id,
                            'deleted_reason' => $reason,
                        ]);

                    $counts['claimed_documents'] = DB::table('application_documents')
                        ->whereIn('application_id', $claimedIds)
                        ->whereNull('deleted_at')
                        ->update([
                            'deleted_at' => now(),
                            'trash_batch_id' => $batchId,
                            'deleted_by' => $actor->id,
                            'deleted_reason' => $reason,
                        ]);
                }
            });
        }

        if (in_array('graduated_accounts', $categories, true)) {
            DB::transaction(function () use ($actor, $batchId, $reason, &$counts): void {
                $gradNums = StudentAccountSetting::query()
                    ->where('academic_status', AcademicStatus::Graduated->value)
                    ->pluck('student_number')
                    ->all();

                if (! empty($gradNums)) {
                    $counts['graduated_accounts'] = DB::table('users')
                        ->whereIn('student_number', $gradNums)
                        ->where('id', '!=', $actor->id)
                        ->whereNull('deleted_at')
                        ->update([
                            'is_active' => false,
                            'deleted_at' => now(),
                            'trash_batch_id' => $batchId,
                            'deleted_by' => $actor->id,
                            'deleted_reason' => $reason,
                        ]);
                }
            });
        }

        if (in_array('old_messages', $categories, true) && Schema::hasTable('messages')) {
            DB::transaction(function () use ($actor, $batchId, $reason, &$counts): void {
                $counts['old_messages'] = DB::table('messages')
                    ->whereNull('deleted_at')
                    ->where('created_at', '<', now()->subDay())
                    ->update([
                        'deleted_at' => now(),
                        'trash_batch_id' => $batchId,
                        'deleted_by' => $actor->id,
                        'deleted_reason' => $reason,
                    ]);
            });
        }

        if (in_array('old_notifications', $categories, true) && Schema::hasTable('notification_logs')) {
            DB::transaction(function () use ($actor, $batchId, $reason, &$counts): void {
                $counts['old_notifications'] = DB::table('notification_logs')
                    ->whereNull('deleted_at')
                    ->where('created_at', '<', now()->subDay())
                    ->update([
                        'deleted_at' => now(),
                        'trash_batch_id' => $batchId,
                        'deleted_by' => $actor->id,
                        'deleted_reason' => $reason,
                    ]);
            });
        }

        if (in_array('old_activity_logs', $categories, true)) {
            $filter = DataFilter::fromArray([
                'preset' => 'date_range',
                'date_to' => now('Asia/Manila')->subDays(90)->format('Y-m-d'),
            ]);
            $res = $this->activityMaintenance->archiveAndPurgeOlderThan(
                filter: $filter,
                actorId: $actor->id,
                reason: $reason,
                batchId: $batchId,
                floorDays: 90,
            );
            $counts['old_activity_logs'] = (int) ($res['total'] ?? 0);
        }

        if ($carryOverUnclaimed) {
            $counts['carried_over_unclaimed'] = DB::table('applications')
                ->where('academic_year', $closingYear)
                ->where('status', '!=', ApplicationStatus::Claimed->value)
                ->whereNull('deleted_at')
                ->update([
                    'academic_year' => $newYear,
                    'semester' => $newSemester,
                    'updated_at' => now(),
                ]);
        }

        $this->termService->apply($newYear, $newSemester, $actor, $reason);

        DataManagementRun::query()->create([
            'batch_id' => $batchId,
            'category' => 'ay_rollover',
            'action' => 'rollover_execute',
            'actor_id' => $actor->id,
            'actor_role' => $actor->role?->value ?? 'admin',
            'reason' => $reason,
            'status' => 'completed',
            'matched_count' => array_sum($counts),
            'affected_count' => array_sum($counts),
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        $this->activityLogger->log('ay.rollover_completed', $actor, null, [
            'closing_year' => $closingYear,
            'new_year' => $newYear,
            'new_semester' => $newSemester,
            'batch_id' => $batchId,
            'counts' => $counts,
        ]);

        return ['dry_run' => false, 'batch_id' => $batchId, 'counts' => $counts];
    }
}
