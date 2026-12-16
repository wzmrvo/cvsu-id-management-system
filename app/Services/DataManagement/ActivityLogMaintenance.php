<?php

namespace App\Services\DataManagement;

use App\Models\ActivityLogCheckpoint;
use DomainException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ActivityLogMaintenance
{
    public function __construct(private readonly ArchiveExportService $archives) {}

    /**
     * @return array{
     *   counts: array<string, int>,
     *   excluded: array<string, int>,
     *   excluded_reasons: list<string>,
     *   samples: list<array{table: string, id: int|string, label: string}>,
     *   estimated_bytes: int,
     *   total: int
     * }
     */
    public function preview(string $action, DataFilter $filter, int $floorDays): array
    {
        $ids = $this->matchingQuery($action, $filter, $floorDays)->pluck('id')->all();
        $count = count($ids);

        $samples = DB::table('activity_logs')
            ->whereIn('id', array_slice($ids, 0, 5))
            ->get(['id', 'action', 'occurred_at'])
            ->map(fn (object $r): array => [
                'table' => 'activity_logs',
                'id' => (int) $r->id,
                'label' => "{$r->action} ({$r->occurred_at})",
            ])
            ->all();

        return [
            'counts' => ['activity_logs' => $count],
            'excluded' => [],
            'excluded_reasons' => [
                'Activity logs can only be purged contiguously from the oldest row after archiving and recording a hash-chain checkpoint.',
            ],
            'samples' => $samples,
            'estimated_bytes' => $count * 768,
            'total' => $count,
        ];
    }

    /**
     * @return array{affected: array<string, int>, total: int}
     */
    public function execute(
        string $action,
        DataFilter $filter,
        int $actorId,
        string $reason,
        string $batchId,
        int $floorDays,
    ): array {
        if ($action === 'trash') {
            $ids = $this->matchingQuery('trash', $filter, $floorDays)->pluck('id')->all();
            $total = 0;
            $now = now();

            foreach (array_chunk($ids, 500) as $chunk) {
                $total += DB::table('activity_logs')
                    ->whereIn('id', $chunk)
                    ->whereNull('deleted_at')
                    ->update([
                        'deleted_at' => $now,
                        'deleted_by' => $actorId,
                        'deleted_reason' => $reason,
                        'trash_batch_id' => $batchId,
                    ]);
            }

            return ['affected' => ['activity_logs' => $total], 'total' => $total];
        }

        if ($action === 'restore') {
            $ids = $this->matchingQuery('restore', $filter, $floorDays)->pluck('id')->all();
            $total = 0;

            foreach (array_chunk($ids, 500) as $chunk) {
                $total += DB::table('activity_logs')
                    ->whereIn('id', $chunk)
                    ->whereNotNull('deleted_at')
                    ->update([
                        'deleted_at' => null,
                        'deleted_by' => null,
                        'deleted_reason' => null,
                        'trash_batch_id' => null,
                    ]);
            }

            return ['affected' => ['activity_logs' => $total], 'total' => $total];
        }

        // Purge: archive + contiguous prefix from oldest row + checkpoint
        return $this->archiveAndPurgeOlderThan($filter, $actorId, $reason, $batchId, $floorDays, false);
    }

    /**
     * Archive and contiguously purge activity_logs from the oldest row up to the cutoff.
     *
     * @return array{affected: array<string, int>, total: int, archive_path: ?string, archive_sha256: ?string}
     */
    public function archiveAndPurgeOlderThan(
        DataFilter $filter,
        int $actorId,
        string $reason,
        string $batchId,
        int $floorDays,
        bool $clearAll = false,
    ): array {
        if ($clearAll && ! config('data_management.allow_log_clear_all')) {
            throw new DomainException('Clearing all activity logs is disabled (ALLOW_LOG_CLEAR_ALL=false).');
        }

        $query = DB::table('activity_logs')->orderBy('id');

        if (! $clearAll) {
            $filter->applyDateColumn($query, 'occurred_at', $floorDays);
        }

        $rows = $query->get(['id', 'occurred_at', 'hash']);

        if ($rows->isEmpty()) {
            return [
                'affected' => ['activity_logs' => 0],
                'total' => 0,
                'archive_path' => null,
                'archive_sha256' => null,
            ];
        }

        // Contiguous prefix check: ensure we start from the oldest row in activity_logs
        $oldestId = (int) DB::table('activity_logs')->min('id');
        if ((int) $rows->first()->id !== $oldestId) {
            throw new DomainException('Activity logs can only be purged contiguously starting from the oldest log entry.');
        }

        $ids = $rows->pluck('id')->map(fn ($v): int => (int) $v)->all();
        $lastRow = $rows->last();

        $archive = $this->archives->exportTableRows(
            batchId: $batchId,
            category: 'activity_log',
            table: 'activity_logs',
            ids: $ids,
        );

        ActivityLogCheckpoint::query()->create([
            'boundary_log_id' => (int) $lastRow->id,
            'boundary_occurred_at' => $lastRow->occurred_at,
            'boundary_hash' => (string) $lastRow->hash,
            'purged_count' => count($ids),
            'archive_path' => $archive['path'],
            'archive_sha256' => $archive['sha256'],
            'actor_id' => $actorId > 0 ? $actorId : null,
            'reason' => $reason,
            'created_at' => now(),
        ]);

        $purged = 0;
        foreach (array_chunk($ids, 500) as $chunk) {
            $purged += DB::table('activity_logs')->whereIn('id', $chunk)->delete();
        }

        return [
            'affected' => ['activity_logs' => $purged],
            'total' => $purged,
            'archive_path' => $archive['path'],
            'archive_sha256' => $archive['sha256'],
        ];
    }

    private function matchingQuery(string $action, DataFilter $filter, int $floorDays): Builder
    {
        $query = DB::table('activity_logs')->orderBy('id');

        if ($action === 'trash') {
            $query->whereNull('deleted_at');
            $filter->applyDateColumn($query, 'occurred_at', $floorDays);
        } else {
            $query->whereNotNull('deleted_at');
            if ($filter->batchId !== null) {
                $query->where('trash_batch_id', $filter->batchId);
            }
        }

        return $query;
    }
}
