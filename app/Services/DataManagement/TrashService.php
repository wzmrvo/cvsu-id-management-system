<?php

namespace App\Services\DataManagement;

use App\Enums\UserRole;
use App\Mail\DataManagementNoticeMail;
use App\Models\DataManagementRun;
use App\Models\DataManagementToken;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\PortalNoticeNotification;
use App\Services\ActivityLogger;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class TrashService
{
    public function __construct(
        private readonly TrashCategoryRegistry $registry,
        private readonly SnapshotService $snapshots,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function executeWithToken(User $actor, DataManagementToken $token, string $reason): DataManagementRun
    {
        $filter = DataFilter::fromArray($token->filters_json ?? []);

        return $this->execute(
            actor: $actor,
            action: $token->action,
            categoryKey: $token->category,
            filter: $filter,
            reason: $reason,
            expectedSnapshotHash: $token->snapshot_hash,
            archivePath: $token->archive_path,
            archiveSha256: $token->archive_sha256,
        );
    }

    public function execute(
        User $actor,
        string $action,
        string $categoryKey,
        DataFilter $filter,
        string $reason,
        ?string $expectedSnapshotHash = null,
        ?string $archivePath = null,
        ?string $archiveSha256 = null,
    ): DataManagementRun {
        if ($action === 'purge' && $categoryKey !== 'upkeep' && ! config('data_management.allow_hard_delete')) {
            throw new DomainException('Permanent deletion is disabled (ALLOW_DATA_HARD_DELETE=false).');
        }

        if ($action === 'purge' && app()->isProduction() && $categoryKey !== 'upkeep' && ! config('data_management.allow_destructive_in_production')) {
            throw new DomainException('Permanent deletion in production requires ALLOW_DESTRUCTIVE_IN_PRODUCTION=true.');
        }

        $lock = Cache::lock('data_management:run_lock', 300);
        if (! $lock->get()) {
            throw new DomainException('Another data management operation is currently in progress. Please wait.');
        }

        $batchId = (string) Str::uuid();
        $startedAt = now();
        $run = null;

        try {
            $snapshot = $this->snapshots->build($categoryKey, $action, $filter, $actor->id);

            if ($expectedSnapshotHash !== null && ! hash_equals($expectedSnapshotHash, $snapshot['snapshot_hash'])) {
                throw new DomainException('Matching records changed since preview. Please preview again before executing.');
            }

            $maxBatch = max(1, (int) (Setting::getValue('data.max_batch_items')['value'] ?? 20000));
            if ($snapshot['total'] > $maxBatch) {
                throw new DomainException("Batch size ({$snapshot['total']}) exceeds maximum allowed ({$maxBatch}). Narrow your date range.");
            }

            $category = $this->registry->get($categoryKey);
            $result = $category->execute($action, $filter, $actor->id, $reason, $batchId);

            $run = DataManagementRun::query()->create([
                'batch_id' => $batchId,
                'actor_id' => $actor->id,
                'actor_role' => $actor->role?->value ?? 'admin',
                'action' => $action,
                'category' => $categoryKey,
                'filters_json' => $filter->toArray(),
                'impact_counts_json' => $result['affected'],
                'snapshot_hash' => $snapshot['snapshot_hash'],
                'status' => 'completed',
                'archive_path' => $archivePath,
                'archive_sha256' => $archiveSha256,
                'reason' => Str::limit($reason, 500, ''),
                'started_at' => $startedAt,
                'finished_at' => now(),
                'created_at' => now(),
            ]);

            $this->activityLogger->log("data_management.{$action}", $actor, $run, [
                'category' => $categoryKey,
                'batch_id' => $batchId,
                'total' => $result['total'],
                'affected' => $result['affected'],
            ]);

            $this->notifyAdmins($actor, $run);

            return $run;
        } catch (Throwable $e) {
            if ($run === null) {
                DataManagementRun::query()->create([
                    'batch_id' => $batchId,
                    'actor_id' => $actor->id,
                    'actor_role' => $actor->role?->value ?? 'admin',
                    'action' => $action,
                    'category' => $categoryKey,
                    'filters_json' => $filter->toArray(),
                    'status' => 'failed',
                    'reason' => Str::limit($reason, 500, ''),
                    'error_message' => Str::limit($e->getMessage(), 1000, ''),
                    'started_at' => $startedAt,
                    'finished_at' => now(),
                    'created_at' => now(),
                ]);
            }

            throw $e;
        } finally {
            $lock->release();
        }
    }

    private function notifyAdmins(User $actor, DataManagementRun $run): void
    {
        try {
            if ($actor->email) {
                Mail::to($actor->email)->queue(new DataManagementNoticeMail($run));
            }
        } catch (Throwable) {
            // Do not fail completed data management run if mail queue fails.
        }

        $otherAdmins = User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->where('id', '!=', $actor->id)
            ->get();

        foreach ($otherAdmins as $admin) {
            $admin->notify(new PortalNoticeNotification(
                title: 'Data management action completed',
                body: "{$actor->name} ran {$run->action} on {$run->category} (batch {$run->batch_id}).",
                actionUrl: route('admin.data.history'),
                actionLabel: 'View history',
            ));
        }
    }
}
