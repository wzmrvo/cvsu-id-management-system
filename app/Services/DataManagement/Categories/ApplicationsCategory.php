<?php

namespace App\Services\DataManagement\Categories;

use App\Enums\ClaimScheduleStatus;
use App\Enums\PrintJobStatus;
use App\Services\DataManagement\DataFilter;
use App\Services\DataManagement\FileTrashService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ApplicationsCategory extends BaseTrashCategory
{
    public function __construct(private readonly FileTrashService $fileTrash) {}

    public function key(): string
    {
        return 'applications';
    }

    public function label(): string
    {
        return 'ID Applications & Claims';
    }

    public function description(): string
    {
        return 'Student ID applications along with linked documents, reviews, claim schedules, claims, and print jobs.';
    }

    public function primaryTable(): string
    {
        return 'applications';
    }

    public function supportsAnonymize(): bool
    {
        return true;
    }

    public function preview(string $action, DataFilter $filter, int $actorId): array
    {
        $ids = $this->matchingQuery($action, $filter)->pluck('id')->all();
        $count = count($ids);

        $docCount = $ids !== [] ? DB::table('application_documents')->whereIn('application_id', $ids)->count() : 0;
        $reviewCount = $ids !== [] ? DB::table('verification_reviews')->whereIn('application_id', $ids)->count() : 0;
        $scheduleCount = $ids !== [] ? DB::table('claim_schedules')->whereIn('application_id', $ids)->count() : 0;
        $claimCount = $ids !== [] ? DB::table('claims')->whereIn('application_id', $ids)->count() : 0;
        $printCount = $ids !== [] ? DB::table('print_jobs')->whereIn('application_id', $ids)->count() : 0;

        $samples = DB::table('applications')
            ->whereIn('id', array_slice($ids, 0, 5))
            ->get(['id', 'student_number', 'status'])
            ->map(fn (object $r): array => [
                'table' => 'applications',
                'id' => (int) $r->id,
                'label' => "App #{$r->id} ({$r->student_number} · {$r->status})",
            ])
            ->all();

        return [
            'counts' => [
                'applications' => $count,
                'application_documents' => $docCount,
                'verification_reviews' => $reviewCount,
                'claim_schedules' => $scheduleCount,
                'claims' => $claimCount,
                'print_jobs' => $printCount,
            ],
            'excluded' => [],
            'excluded_reasons' => [
                'Applications with active claiming schedules or queued/printing jobs are excluded unless already trashed.',
            ],
            'samples' => $samples,
            'estimated_bytes' => ($count * 2048) + ($docCount * 150000),
            'total' => $count,
        ];
    }

    public function execute(string $action, DataFilter $filter, int $actorId, string $reason, string $batchId): array
    {
        $ids = $this->matchingQuery($action, $filter)->pluck('id')->all();

        if ($action === 'trash') {
            $trashedApps = $this->trashByIds('applications', $ids, $actorId, $reason, $batchId);

            if ($ids !== []) {
                $docs = DB::table('application_documents')
                    ->whereIn('application_id', $ids)
                    ->whereNull('deleted_at')
                    ->get();

                foreach ($docs as $doc) {
                    $this->fileTrash->moveToTrash(
                        batchId: $batchId,
                        sourceTable: 'application_documents',
                        sourceId: (int) $doc->id,
                        disk: (string) ($doc->disk ?: 'local'),
                        originalPath: (string) $doc->path,
                        mimeType: $doc->mime,
                        sizeBytes: (int) ($doc->size_bytes ?? 0),
                        sha256: $doc->sha256,
                    );
                }

                $this->trashByIds('application_documents', $docs->pluck('id')->all(), $actorId, $reason, $batchId);
                $this->trashByIds('photo_enhancements', DB::table('photo_enhancements')->whereIn('application_id', $ids)->whereNull('deleted_at')->pluck('id')->all(), $actorId, $reason, $batchId);
                $this->trashByIds('verification_reviews', DB::table('verification_reviews')->whereIn('application_id', $ids)->whereNull('deleted_at')->pluck('id')->all(), $actorId, $reason, $batchId);
                $this->trashByIds('claim_schedules', DB::table('claim_schedules')->whereIn('application_id', $ids)->whereNull('deleted_at')->pluck('id')->all(), $actorId, $reason, $batchId);
                $this->trashByIds('claims', DB::table('claims')->whereIn('application_id', $ids)->whereNull('deleted_at')->pluck('id')->all(), $actorId, $reason, $batchId);
                $this->trashByIds('print_jobs', DB::table('print_jobs')->whereIn('application_id', $ids)->whereNull('deleted_at')->pluck('id')->all(), $actorId, $reason, $batchId);
            }

            return ['affected' => ['applications' => $trashedApps], 'total' => $trashedApps];
        }

        if ($action === 'restore') {
            $restoredApps = $this->restoreByIds('applications', $ids);

            if ($ids !== []) {
                $docIds = DB::table('application_documents')->whereIn('application_id', $ids)->whereNotNull('deleted_at')->pluck('id')->all();
                foreach ($docIds as $docId) {
                    $this->fileTrash->restoreFromTrash('application_documents', (int) $docId);
                }

                $this->restoreByIds('application_documents', $docIds);
                $this->restoreByIds('photo_enhancements', DB::table('photo_enhancements')->whereIn('application_id', $ids)->whereNotNull('deleted_at')->pluck('id')->all());
                $this->restoreByIds('verification_reviews', DB::table('verification_reviews')->whereIn('application_id', $ids)->whereNotNull('deleted_at')->pluck('id')->all());
                $this->restoreByIds('claim_schedules', DB::table('claim_schedules')->whereIn('application_id', $ids)->whereNotNull('deleted_at')->pluck('id')->all());
                $this->restoreByIds('claims', DB::table('claims')->whereIn('application_id', $ids)->whereNotNull('deleted_at')->pluck('id')->all());
                $this->restoreByIds('print_jobs', DB::table('print_jobs')->whereIn('application_id', $ids)->whereNotNull('deleted_at')->pluck('id')->all());
            }

            return ['affected' => ['applications' => $restoredApps], 'total' => $restoredApps];
        }

        if ($action === 'anonymize') {
            $anonymized = 0;
            foreach (array_chunk($ids, 500) as $chunk) {
                foreach ($chunk as $id) {
                    $anonymized += DB::table('applications')->where('id', $id)->update([
                        'last_name' => 'REDACTED',
                        'first_name' => 'REDACTED',
                        'middle_name' => null,
                        'street_address' => null,
                        'guardian_name' => null,
                        'guardian_contact' => null,
                    ]);
                }
            }

            return ['affected' => ['applications' => $anonymized], 'total' => $anonymized];
        }

        if ($ids !== []) {
            $docIds = DB::table('application_documents')->whereIn('application_id', $ids)->pluck('id')->all();
            foreach ($docIds as $docId) {
                $this->fileTrash->purgeFromTrash('application_documents', (int) $docId);
            }

            DB::table('message_threads')->whereIn('application_id', $ids)->update(['application_id' => null]);
            DB::table('claims')->whereIn('application_id', $ids)->update(['print_job_id' => null, 'face_document_id' => null, 'signature_document_id' => null]);
            DB::table('print_jobs')->whereIn('application_id', $ids)->delete();
            DB::table('claims')->whereIn('application_id', $ids)->delete();
            DB::table('claim_schedules')->whereIn('application_id', $ids)->update(['previous_schedule_id' => null]);
            DB::table('claim_schedules')->whereIn('application_id', $ids)->delete();
            DB::table('verification_reviews')->whereIn('application_id', $ids)->delete();
            DB::table('photo_enhancements')->whereIn('application_id', $ids)->delete();
            DB::table('application_documents')->whereIn('application_id', $ids)->update(['derived_from_id' => null]);
            DB::table('application_documents')->whereIn('application_id', $ids)->delete();
        }

        $purgedApps = $this->purgeTrashedByIds('applications', $ids);

        return ['affected' => ['applications' => $purgedApps], 'total' => $purgedApps];
    }

    private function matchingQuery(string $action, DataFilter $filter): Builder
    {
        $query = DB::table('applications');

        if ($filter->academicYear !== null) {
            $query->where('academic_year', $filter->academicYear);
        }

        if ($action === 'trash' || $action === 'anonymize') {
            $query->whereNull('deleted_at');
            $filter->applyDateColumn($query, 'created_at', $this->retentionFloorDays());

            $query->whereNotExists(function (Builder $sub): void {
                $sub->selectRaw('1')
                    ->from('claim_schedules')
                    ->whereColumn('claim_schedules.application_id', 'applications.id')
                    ->whereNull('claim_schedules.deleted_at')
                    ->whereIn('claim_schedules.status', [
                        ClaimScheduleStatus::ProvisionalHold->value,
                        ClaimScheduleStatus::Scheduled->value,
                    ]);
            });

            $query->whereNotExists(function (Builder $sub): void {
                $sub->selectRaw('1')
                    ->from('print_jobs')
                    ->whereColumn('print_jobs.application_id', 'applications.id')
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
