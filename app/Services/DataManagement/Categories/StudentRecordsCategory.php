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

    /**
     * @return list<string>
     */
    public function allTables(): array
    {
        return ['enrollment_records', 'enrollment_imports'];
    }

    public function preview(string $action, DataFilter $filter, int $actorId): array
    {
        $recordIds = $this->matchingQuery($action, $filter)->pluck('id')->all();
        $importIds = $action !== 'trash'
            ? DB::table('enrollment_imports')->whereNotNull('deleted_at')->when($filter->batchId !== null, fn (Builder $q) => $q->where('trash_batch_id', $filter->batchId))->pluck('id')->all()
            : [];
        $count = count($recordIds) + count($importIds);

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
            'counts' => [
                'enrollment_records' => count($recordIds),
                'enrollment_imports' => count($importIds),
            ],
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
        $importIds = $action !== 'trash'
            ? DB::table('enrollment_imports')->whereNotNull('deleted_at')->when($filter->batchId !== null, fn (Builder $q) => $q->where('trash_batch_id', $filter->batchId))->pluck('id')->all()
            : [];

        if ($action === 'trash') {
            $affected = $this->trashByIds('enrollment_records', $ids, $actorId, $reason, $batchId);

            return ['affected' => ['enrollment_records' => $affected], 'total' => $affected];
        }

        if ($action === 'restore') {
            $r = $this->restoreByIds('enrollment_records', $ids);
            $i = $this->restoreByIds('enrollment_imports', $importIds);

            return ['affected' => ['enrollment_records' => $r, 'enrollment_imports' => $i], 'total' => $r + $i];
        }

        if ($importIds !== []) {
            DB::table('enrollment_records')->whereIn('import_id', $importIds)->update(['import_id' => null]);
            DB::table('enrollment_records')->whereIn('last_import_id', $importIds)->update(['last_import_id' => null]);
            DB::table('enrollment_records')->whereIn('first_seen_import_id', $importIds)->update(['first_seen_import_id' => null]);
            DB::table('enrollment_record_changes')->whereIn('import_id', $importIds)->update(['import_id' => null]);
            DB::table('enrollment_import_rows')->whereIn('import_id', $importIds)->delete();
        }

        $r = $this->purgeTrashedByIds('enrollment_records', $ids);
        $i = $this->purgeTrashedByIds('enrollment_imports', $importIds);

        return [
            'affected' => ['enrollment_records' => $r, 'enrollment_imports' => $i],
            'total' => $r + $i,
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
