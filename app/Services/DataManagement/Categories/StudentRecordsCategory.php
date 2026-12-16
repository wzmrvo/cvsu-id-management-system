<?php

namespace App\Services\DataManagement\Categories;

use App\Services\DataManagement\DataFilter;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StudentRecordsCategory extends BaseTrashCategory
{
    public function key(): string
    {
        return 'student_records';
    }

    public function label(): string
    {
        return 'CSV Student Records & Imports';
    }

    public function description(): string
    {
        return 'Imported enrollment records and CSV import batches (excludes records linked to active applications unless included).';
    }

    public function primaryTable(): string
    {
        return 'enrollment_records';
    }

    public function preview(string $action, DataFilter $filter, int $actorId): array
    {
        $recordIds = $this->matchingQuery($action, $filter)->pluck('id')->all();
        $count = count($recordIds);

        $samples = DB::table('enrollment_records')
            ->whereIn('id', array_slice($recordIds, 0, 5))
            ->get(['id', 'student_number', 'academic_year'])
            ->map(fn (object $r): array => [
                'table' => 'enrollment_records',
                'id' => (int) $r->id,
                'label' => "{$r->student_number} ({$r->academic_year})",
            ])
            ->all();

        return [
            'counts' => ['enrollment_records' => $count],
            'excluded' => [],
            'excluded_reasons' => [
                'Enrollment records referenced by active non-trashed applications are excluded unless Include Linked is enabled.',
            ],
            'samples' => $samples,
            'estimated_bytes' => $count * 1024,
            'total' => $count,
        ];
    }

    public function execute(string $action, DataFilter $filter, int $actorId, string $reason, string $batchId): array
    {
        $ids = $this->matchingQuery($action, $filter)->pluck('id')->all();

        $affected = match ($action) {
            'trash' => $this->trashByIds('enrollment_records', $ids, $actorId, $reason, $batchId),
            'restore' => $this->restoreByIds('enrollment_records', $ids),
            default => $this->purgeTrashedByIds('enrollment_records', $ids),
        };

        return [
            'affected' => ['enrollment_records' => $affected],
            'total' => $affected,
        ];
    }

    private function matchingQuery(string $action, DataFilter $filter): Builder
    {
        $query = DB::table('enrollment_records');

        if ($filter->academicYear !== null) {
            $query->where('academic_year', $filter->academicYear);
        }

        if ($action === 'trash') {
            $query->whereNull('deleted_at');
            $filter->applyDateColumn($query, 'created_at', $this->retentionFloorDays());

            if (! $filter->includeLinked) {
                $query->whereNotExists(function (Builder $sub): void {
                    $sub->selectRaw('1')
                        ->from('applications')
                        ->whereColumn('applications.enrollment_record_id', 'enrollment_records.id')
                        ->whereNull('applications.deleted_at');
                });
            }
        } else {
            $query->whereNotNull('deleted_at');
            $this->applyBatchFilter($query, $filter);
        }

        return $query;
    }
}
