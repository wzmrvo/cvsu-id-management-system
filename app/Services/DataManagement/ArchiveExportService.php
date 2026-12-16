<?php

namespace App\Services\DataManagement;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ArchiveExportService
{
    /**
     * Sensitive columns stripped from archives by default.
     *
     * @var list<string>
     */
    private array $redactedColumns = [
        'password',
        'remember_token',
        'address',
        'street_address',
        'guardian_name',
        'guardian_contact',
        'details',
    ];

    /**
     * Export matching rows for a table into a gzipped NDJSON archive with SHA-256 manifest.
     *
     * @param  list<int|string>  $ids
     * @return array{path: string, sha256: string, rows: int}
     */
    public function exportTableRows(
        string $batchId,
        string $category,
        string $table,
        array $ids,
        string $idColumn = 'id',
    ): array {
        $dir = 'data-management/archives';
        $relativePath = "{$dir}/{$batchId}-{$category}.ndjson.gz";
        $manifestPath = "{$dir}/{$batchId}-{$category}.manifest.json";

        Storage::disk('local')->makeDirectory($dir);
        $fullPath = Storage::disk('local')->path($relativePath);

        $gz = gzopen($fullPath, 'wb9');
        $exportedCount = 0;

        if ($gz !== false) {
            foreach (array_chunk($ids, 500) as $chunk) {
                $rows = DB::table($table)->whereIn($idColumn, $chunk)->get();
                foreach ($rows as $row) {
                    $data = (array) $row;
                    foreach ($this->redactedColumns as $col) {
                        if (array_key_exists($col, $data)) {
                            $data[$col] = '[REDACTED]';
                        }
                    }
                    gzwrite($gz, json_encode($data, JSON_UNESCAPED_SLASHES)."\n");
                    $exportedCount++;
                }
            }
            gzclose($gz);
        }

        $sha256 = is_file($fullPath) ? (hash_file('sha256', $fullPath) ?: '') : '';

        Storage::disk('local')->put($manifestPath, json_encode([
            'batch_id' => $batchId,
            'category' => $category,
            'table' => $table,
            'rows' => $exportedCount,
            'sha256' => $sha256,
            'generated_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return [
            'path' => $relativePath,
            'sha256' => $sha256,
            'rows' => $exportedCount,
        ];
    }
}
