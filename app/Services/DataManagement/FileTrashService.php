<?php

namespace App\Services\DataManagement;

use App\Models\TrashFile;
use Illuminate\Support\Facades\Storage;

class FileTrashService
{
    public function moveToTrash(
        string $batchId,
        string $sourceTable,
        int $sourceId,
        string $disk,
        string $originalPath,
        ?string $mimeType = null,
        int $sizeBytes = 0,
        ?string $sha256 = null,
    ): ?TrashFile {
        if ($originalPath === '') {
            return null;
        }

        $storage = Storage::disk($disk);
        $trashPath = 'data-management/trash/'.$batchId.'/'.ltrim($originalPath, '/');

        if ($storage->exists($originalPath)) {
            $stream = $storage->readStream($originalPath);
            if ($stream !== false && $stream !== null) {
                $storage->writeStream($trashPath, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
                $storage->delete($originalPath);
            }
        }

        return TrashFile::query()->create([
            'batch_id' => $batchId,
            'source_table' => $sourceTable,
            'source_id' => $sourceId,
            'original_disk' => $disk,
            'original_path' => $originalPath,
            'trash_path' => $trashPath,
            'mime_type' => $mimeType,
            'size_bytes' => $sizeBytes,
            'sha256' => $sha256,
            'trashed_at' => now(),
            'created_at' => now(),
        ]);
    }

    public function restoreFromTrash(string $sourceTable, int $sourceId): int
    {
        $restored = 0;

        $records = TrashFile::query()
            ->where('source_table', $sourceTable)
            ->where('source_id', $sourceId)
            ->whereNull('restored_at')
            ->whereNull('purged_at')
            ->get();

        foreach ($records as $record) {
            $storage = Storage::disk($record->original_disk);

            if ($storage->exists($record->trash_path)) {
                $stream = $storage->readStream($record->trash_path);
                if ($stream !== false && $stream !== null) {
                    $storage->writeStream($record->original_path, $stream);
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                    $storage->delete($record->trash_path);
                }
            }

            $record->forceFill(['restored_at' => now()])->save();
            $restored++;
        }

        return $restored;
    }

    public function purgeFromTrash(string $sourceTable, int $sourceId): int
    {
        $purged = 0;

        $records = TrashFile::query()
            ->where('source_table', $sourceTable)
            ->where('source_id', $sourceId)
            ->whereNull('purged_at')
            ->get();

        foreach ($records as $record) {
            $storage = Storage::disk($record->original_disk);

            if ($storage->exists($record->trash_path)) {
                $storage->delete($record->trash_path);
            }

            if ($storage->exists($record->original_path)) {
                $storage->delete($record->original_path);
            }

            $record->forceFill(['purged_at' => now()])->save();
            $purged++;
        }

        return $purged;
    }
}
