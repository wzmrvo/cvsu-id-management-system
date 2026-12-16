<?php

namespace App\Services\DataManagement\Categories;

use App\Enums\DocumentState;
use App\Services\DataManagement\DataFilter;
use App\Services\DataManagement\FileTrashService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PhotosFilesCategory extends BaseTrashCategory
{
    public function __construct(private readonly FileTrashService $fileTrash) {}

    public function key(): string
    {
        return 'photos_files';
    }

    public function label(): string
    {
        return 'Photos & Uploaded Files';
    }

    public function description(): string
    {
        return 'Superseded/archived application documents and photo enhancement derivatives on private storage.';
    }

    public function primaryTable(): string
    {
        return 'application_documents';
    }

    public function preview(string $action, DataFilter $filter, int $actorId): array
    {
        $ids = $this->matchingQuery($action, $filter)->pluck('id')->all();
        $count = count($ids);
        $bytes = $ids !== []
            ? (int) DB::table('application_documents')->whereIn('id', $ids)->sum('size_bytes')
            : 0;

        $samples = DB::table('application_documents')
            ->whereIn('id', array_slice($ids, 0, 5))
            ->get(['id', 'type', 'original_name'])
            ->map(fn (object $r): array => [
                'table' => 'application_documents',
                'id' => (int) $r->id,
                'label' => "{$r->type} ({$r->original_name})",
            ])
            ->all();

        return [
            'counts' => ['application_documents' => $count],
            'excluded' => [],
            'excluded_reasons' => [
                'Active primary documents on non-trashed applications are excluded; only superseded/unaccepted documents qualify.',
            ],
            'samples' => $samples,
            'estimated_bytes' => $bytes,
            'total' => $count,
        ];
    }

    public function execute(string $action, DataFilter $filter, int $actorId, string $reason, string $batchId): array
    {
        $ids = $this->matchingQuery($action, $filter)->pluck('id')->all();

        if ($action === 'trash') {
            $docs = $ids !== [] ? DB::table('application_documents')->whereIn('id', $ids)->get() : collect();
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

            $trashed = $this->trashByIds('application_documents', $ids, $actorId, $reason, $batchId);

            return ['affected' => ['application_documents' => $trashed], 'total' => $trashed];
        }

        if ($action === 'restore') {
            foreach ($ids as $id) {
                $this->fileTrash->restoreFromTrash('application_documents', (int) $id);
            }

            $restored = $this->restoreByIds('application_documents', $ids);

            return ['affected' => ['application_documents' => $restored], 'total' => $restored];
        }

        foreach ($ids as $id) {
            $this->fileTrash->purgeFromTrash('application_documents', (int) $id);
        }

        if ($ids !== []) {
            DB::table('photo_enhancements')->whereIn('source_document_id', $ids)->delete();
            DB::table('photo_enhancements')->whereIn('result_document_id', $ids)->update(['result_document_id' => null]);
            DB::table('claims')->whereIn('face_document_id', $ids)->update(['face_document_id' => null]);
            DB::table('claims')->whereIn('signature_document_id', $ids)->update(['signature_document_id' => null]);
            DB::table('application_documents')->whereIn('derived_from_id', $ids)->update(['derived_from_id' => null]);
        }

        $purged = $this->purgeTrashedByIds('application_documents', $ids);

        return ['affected' => ['application_documents' => $purged], 'total' => $purged];
    }

    private function matchingQuery(string $action, DataFilter $filter): Builder
    {
        $query = DB::table('application_documents');

        if ($action === 'trash') {
            $query->whereNull('deleted_at')
                ->where('state', '!=', DocumentState::Active->value);
            $filter->applyDateColumn($query, 'created_at', $this->retentionFloorDays());
        } else {
            $query->whereNotNull('deleted_at');
            $this->applyBatchFilter($query, $filter);
        }

        return $query;
    }
}
