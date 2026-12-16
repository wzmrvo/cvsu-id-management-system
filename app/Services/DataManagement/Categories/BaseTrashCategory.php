<?php

namespace App\Services\DataManagement\Categories;

use App\Models\Setting;
use App\Services\DataManagement\DataFilter;
use App\Services\DataManagement\TrashCategory;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

abstract class BaseTrashCategory implements TrashCategory
{
    public function retentionFloorDays(): int
    {
        $floors = Setting::getValue('retention_floor_days', []);

        return (int) ($floors[$this->key()] ?? 30);
    }

    public function supportsAnonymize(): bool
    {
        return false;
    }

    /**
     * @return list<string>
     */
    public function allTables(): array
    {
        return [$this->primaryTable()];
    }

    /**
     * Mark matching rows as trashed in chunks.
     *
     * @param  list<int|string>  $ids
     */
    protected function trashByIds(
        string $table,
        array $ids,
        int $actorId,
        string $reason,
        string $batchId,
        string $idColumn = 'id',
    ): int {
        if ($ids === []) {
            return 0;
        }

        $now = now();
        $total = 0;

        foreach (array_chunk($ids, 500) as $chunk) {
            $total += DB::table($table)
                ->whereIn($idColumn, $chunk)
                ->whereNull('deleted_at')
                ->update([
                    'deleted_at' => $now,
                    'deleted_by' => $actorId,
                    'deleted_reason' => $reason,
                    'trash_batch_id' => $batchId,
                ]);
        }

        return $total;
    }

    /**
     * Restore trashed rows in chunks.
     *
     * @param  list<int|string>  $ids
     */
    protected function restoreByIds(string $table, array $ids, string $idColumn = 'id'): int
    {
        if ($ids === []) {
            return 0;
        }

        $total = 0;

        foreach (array_chunk($ids, 500) as $chunk) {
            $total += DB::table($table)
                ->whereIn($idColumn, $chunk)
                ->whereNotNull('deleted_at')
                ->update([
                    'deleted_at' => null,
                    'deleted_by' => null,
                    'deleted_reason' => null,
                    'trash_batch_id' => null,
                ]);
        }

        return $total;
    }

    /**
     * Permanently delete trashed rows in chunks.
     *
     * @param  list<int|string>  $ids
     */
    protected function purgeTrashedByIds(string $table, array $ids, string $idColumn = 'id'): int
    {
        if ($ids === []) {
            return 0;
        }

        $total = 0;

        foreach (array_chunk($ids, 500) as $chunk) {
            $total += DB::table($table)
                ->whereIn($idColumn, $chunk)
                ->whereNotNull('deleted_at')
                ->delete();
        }

        return $total;
    }

    protected function applyBatchFilter(Builder $query, DataFilter $filter): Builder
    {
        if ($filter->batchId !== null) {
            $query->where('trash_batch_id', $filter->batchId);
        }

        return $query;
    }
}
