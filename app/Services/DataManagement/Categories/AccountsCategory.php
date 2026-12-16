<?php

namespace App\Services\DataManagement\Categories;

use App\Enums\ClaimScheduleStatus;
use App\Enums\PrintJobStatus;
use App\Enums\UserRole;
use App\Services\DataManagement\DataFilter;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountsCategory extends BaseTrashCategory
{
    public function key(): string
    {
        return 'accounts';
    }

    public function label(): string
    {
        return 'Student & Staff Accounts';
    }

    public function description(): string
    {
        return 'Inactive or old student and staff accounts (excludes active admins, current actor, and accounts with active claiming schedules or printing).';
    }

    public function primaryTable(): string
    {
        return 'users';
    }

    public function supportsAnonymize(): bool
    {
        return true;
    }

    public function preview(string $action, DataFilter $filter, int $actorId): array
    {
        $query = $this->matchingQuery($action, $filter, $actorId);
        $ids = (clone $query)->pluck('id')->all();
        $count = count($ids);

        $excludedAdmin = DB::table('users')
            ->whereNull('deleted_at')
            ->where(function (Builder $q) use ($actorId): void {
                $q->where('role', UserRole::Admin->value)->orWhere('id', $actorId);
            })
            ->count();

        $samples = DB::table('users')
            ->whereIn('id', array_slice($ids, 0, 5))
            ->get(['id', 'name', 'role'])
            ->map(fn (object $r): array => [
                'table' => 'users',
                'id' => (int) $r->id,
                'label' => "{$r->name} ({$r->role})",
            ])
            ->all();

        $appCount = $ids !== []
            ? DB::table('applications')->whereIn('user_id', $ids)->when($action === 'trash', fn (Builder $q) => $q->whereNull('deleted_at'))->count()
            : 0;

        return [
            'counts' => [
                'users' => $count,
                'applications' => $appCount,
            ],
            'excluded' => [
                'protected_admins_or_self' => $excludedAdmin,
            ],
            'excluded_reasons' => [
                'Active Admin accounts and the currently signed-in administrator are always excluded.',
                'Accounts with active claiming schedules or queued/printing jobs are excluded unless already trashed.',
            ],
            'samples' => $samples,
            'estimated_bytes' => ($count * 1024) + ($appCount * 2048),
            'total' => $count,
        ];
    }

    public function execute(string $action, DataFilter $filter, int $actorId, string $reason, string $batchId): array
    {
        $ids = $this->matchingQuery($action, $filter, $actorId)->pluck('id')->all();

        if ($action === 'trash') {
            $trashedUsers = $this->trashByIds('users', $ids, $actorId, $reason, $batchId);

            if ($ids !== [] && Schema::hasTable('sessions')) {
                DB::table('sessions')->whereIn('user_id', $ids)->delete();
            }

            $appIds = $ids !== []
                ? DB::table('applications')->whereIn('user_id', $ids)->whereNull('deleted_at')->pluck('id')->all()
                : [];
            $trashedApps = $this->trashByIds('applications', $appIds, $actorId, $reason, $batchId);

            if ($ids !== []) {
                $settingIds = DB::table('student_account_settings')->whereIn('user_id', $ids)->whereNull('deleted_at')->pluck('id')->all();
                $this->trashByIds('student_account_settings', $settingIds, $actorId, $reason, $batchId);
            }

            return [
                'affected' => ['users' => $trashedUsers, 'applications' => $trashedApps],
                'total' => $trashedUsers,
            ];
        }

        if ($action === 'restore') {
            $restoredUsers = $this->restoreByIds('users', $ids);
            $appIds = $ids !== []
                ? DB::table('applications')
                    ->whereIn('user_id', $ids)
                    ->whereNotNull('deleted_at')
                    ->when($filter->batchId !== null, fn (Builder $q) => $q->where('trash_batch_id', $filter->batchId))
                    ->pluck('id')
                    ->all()
                : [];
            $restoredApps = $this->restoreByIds('applications', $appIds);

            if ($ids !== []) {
                $settingIds = DB::table('student_account_settings')->whereIn('user_id', $ids)->whereNotNull('deleted_at')->pluck('id')->all();
                $this->restoreByIds('student_account_settings', $settingIds);
            }

            return [
                'affected' => ['users' => $restoredUsers, 'applications' => $restoredApps],
                'total' => $restoredUsers,
            ];
        }

        if ($action === 'anonymize') {
            $anonymized = 0;
            foreach (array_chunk($ids, 500) as $chunk) {
                foreach ($chunk as $id) {
                    $anonymized += DB::table('users')->where('id', $id)->update([
                        'name' => "Anonymized User #{$id}",
                        'email' => "anonymized-{$id}@anonymized.invalid",
                        'student_number' => null,
                        'employee_id' => null,
                        'is_active' => false,
                        'remember_token' => null,
                    ]);
                }
            }

            return [
                'affected' => ['users' => $anonymized],
                'total' => $anonymized,
            ];
        }

        $purgedApps = 0;
        if ($ids !== []) {
            $appIds = DB::table('applications')->whereIn('user_id', $ids)->pluck('id')->all();
            if ($appIds !== []) {
                DB::table('message_threads')->whereIn('application_id', $appIds)->update(['application_id' => null]);
                DB::table('claims')->whereIn('application_id', $appIds)->update(['print_job_id' => null, 'face_document_id' => null, 'signature_document_id' => null]);
                DB::table('print_jobs')->whereIn('application_id', $appIds)->delete();
                DB::table('claims')->whereIn('application_id', $appIds)->delete();
                DB::table('claim_schedules')->whereIn('application_id', $appIds)->update(['previous_schedule_id' => null]);
                DB::table('claim_schedules')->whereIn('application_id', $appIds)->delete();
                DB::table('verification_reviews')->whereIn('application_id', $appIds)->delete();
                DB::table('photo_enhancements')->whereIn('application_id', $appIds)->delete();
                DB::table('application_documents')->whereIn('application_id', $appIds)->update(['derived_from_id' => null]);
                DB::table('application_documents')->whereIn('application_id', $appIds)->delete();
                $purgedApps = DB::table('applications')->whereIn('id', $appIds)->delete();
            }

            DB::table('student_account_settings')->whereIn('user_id', $ids)->delete();
            DB::table('activity_logs')->whereIn('actor_id', $ids)->update(['actor_id' => null]);
            DB::table('data_subject_requests')->whereIn('user_id', $ids)->delete();
            DB::table('notification_logs')->whereIn('user_id', $ids)->delete();
            DB::table('message_recipients')->whereIn('user_id', $ids)->delete();
            DB::table('message_threads')->whereIn('assigned_to', $ids)->update(['assigned_to' => null]);

            if ($actorId > 0) {
                DB::table('enrollment_imports')->whereIn('imported_by', $ids)->update(['imported_by' => $actorId]);
                DB::table('verification_reviews')->whereIn('reviewer_id', $ids)->update(['reviewer_id' => $actorId]);
                DB::table('application_documents')->whereIn('uploaded_by', $ids)->update(['uploaded_by' => $actorId]);
                DB::table('photo_enhancements')->whereIn('requested_by', $ids)->update(['requested_by' => $actorId]);
                DB::table('message_threads')->whereIn('created_by', $ids)->update(['created_by' => $actorId]);
                DB::table('messages')->whereIn('sender_id', $ids)->update(['sender_id' => $actorId]);
                DB::table('announcements')->whereIn('confirmed_by', $ids)->update(['confirmed_by' => $actorId]);
                DB::table('claims')->whereIn('verified_by', $ids)->update(['verified_by' => null]);
                DB::table('claims')->whereIn('claimed_by', $ids)->update(['claimed_by' => null]);
                DB::table('print_jobs')->whereIn('requested_by', $ids)->update(['requested_by' => $actorId]);
            }
        }

        $purgedUsers = $this->purgeTrashedByIds('users', $ids);

        return [
            'affected' => ['users' => $purgedUsers, 'applications' => $purgedApps],
            'total' => $purgedUsers,
        ];
    }

    private function matchingQuery(string $action, DataFilter $filter, int $actorId): Builder
    {
        $query = DB::table('users')
            ->where('id', '!=', $actorId)
            ->where('role', '!=', UserRole::Admin->value);

        if ($action === 'trash' || $action === 'anonymize') {
            $query->whereNull('deleted_at');
            if ($filter->preset === 'deactivated') {
                $query->where('is_active', false);
            } else {
                $filter->applyDateColumn($query, 'created_at', $this->retentionFloorDays());
            }

            // Exclude users with active claim schedules or active print jobs
            $query->whereNotExists(function (Builder $sub): void {
                $sub->selectRaw('1')
                    ->from('applications')
                    ->join('claim_schedules', 'claim_schedules.application_id', '=', 'applications.id')
                    ->whereColumn('applications.user_id', 'users.id')
                    ->whereNull('applications.deleted_at')
                    ->whereNull('claim_schedules.deleted_at')
                    ->whereIn('claim_schedules.status', [
                        ClaimScheduleStatus::ProvisionalHold->value,
                        ClaimScheduleStatus::Scheduled->value,
                    ]);
            });

            $query->whereNotExists(function (Builder $sub): void {
                $sub->selectRaw('1')
                    ->from('applications')
                    ->join('print_jobs', 'print_jobs.application_id', '=', 'applications.id')
                    ->whereColumn('applications.user_id', 'users.id')
                    ->whereNull('print_jobs.deleted_at')
                    ->whereIn('print_jobs.status', [
                        PrintJobStatus::Queued->value,
                        PrintJobStatus::Leased->value,
                        PrintJobStatus::Sent->value,
                    ]);
            });
        } else {
            $query->whereNotNull('deleted_at');
            $this->applyBatchFilter($query, $filter);
        }

        return $query;
    }
}
