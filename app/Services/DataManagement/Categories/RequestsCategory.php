<?php

namespace App\Services\DataManagement\Categories;

use App\Enums\DataSubjectRequestStatus;
use App\Services\DataManagement\DataFilter;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class RequestsCategory extends BaseTrashCategory
{
    public function key(): string
    {
        return 'requests';
    }

    public function label(): string
    {
        return 'Privacy & Data Subject Requests';
    }

    public function description(): string
    {
        return 'Completed/closed data subject requests (open requests excluded; 365-day retention floor by default).';
    }

    public function primaryTable(): string
    {
        return 'data_subject_requests';
    }

    public function preview(string $action, DataFilter $filter, int $actorId): array
    {
        $ids = $this->matchingQuery($action, $filter)->pluck('id')->all();
        $count = count($ids);

        $samples = DB::table('data_subject_requests')
            ->whereIn('id', array_slice($ids, 0, 5))
            ->get(['id', 'type', 'status'])
            ->map(fn (object $r): array => [
                'table' => 'data_subject_requests',
                'id' => (int) $r->id,
                'label' => "DSR #{$r->id} ({$r->type} · {$r->status})",
            ])
            ->all();

        return [
            'counts' => ['data_subject_requests' => $count],
            'excluded' => [],
            'excluded_reasons' => [
                'Open or pending data subject requests are always excluded.',
            ],
            'samples' => $samples,
            'estimated_bytes' => $count * 768,
            'total' => $count,
        ];
    }

    public function execute(string $action, DataFilter $filter, int $actorId, string $reason, string $batchId): array
    {
        $ids = $this->matchingQuery($action, $filter)->pluck('id')->all();

        $affected = match ($action) {
            'trash' => $this->trashByIds('data_subject_requests', $ids, $actorId, $reason, $batchId),
            'restore' => $this->restoreByIds('data_subject_requests', $ids),
            default => $this->purgeTrashedByIds('data_subject_requests', $ids),
        };

        return ['affected' => ['data_subject_requests' => $affected], 'total' => $affected];
    }

    private function matchingQuery(string $action, DataFilter $filter): Builder
    {
        $query = DB::table('data_subject_requests');

        if ($action === 'trash') {
            $query->whereNull('deleted_at')
                ->whereIn('status', [
                    DataSubjectRequestStatus::Completed->value,
                    DataSubjectRequestStatus::Declined->value,
                ]);
            $filter->applyDateColumn($query, 'created_at', $this->retentionFloorDays());
        } else {
            $query->whereNotNull('deleted_at');
            $this->applyBatchFilter($query, $filter);
        }

        return $query;
    }
}
