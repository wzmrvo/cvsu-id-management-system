<?php

namespace App\Services\DataManagement;

use App\Models\ApplicationDocument;
use App\Models\PrintJob;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class FileStorageMeter
{
    public function diskName(): string
    {
        return (string) config('filesystems.default', 'local');
    }

    /**
     * Measure file counts and sizes by category on the configured private disk + logs.
     *
     * @return array{
     *     disk: string,
     *     used_bytes: int,
     *     used_mb: float,
     *     limit_mb: int,
     *     percent: float,
     *     band: string,
     *     upload_blocked: bool,
     *     ephemeral_warning: bool,
     *     breakdown: array<string, array{count: int, bytes: int, mb: float}>,
     *     orphans: list<string>,
     *     missing_db_files: int,
     *     table_watch: list<array{table: string, rows: int}>
     * }
     */
    public function summary(bool $scanOrphans = false): array
    {
        $diskName = $this->diskName();
        $disk = Storage::disk($diskName);

        $breakdown = [
            'photos' => ['count' => 0, 'bytes' => 0, 'mb' => 0.0],
            'enhanced_photos' => ['count' => 0, 'bytes' => 0, 'mb' => 0.0],
            'signatures' => ['count' => 0, 'bytes' => 0, 'mb' => 0.0],
            'documents' => ['count' => 0, 'bytes' => 0, 'mb' => 0.0],
            'print_pdfs' => ['count' => 0, 'bytes' => 0, 'mb' => 0.0],
            'archives' => ['count' => 0, 'bytes' => 0, 'mb' => 0.0],
            'logs' => ['count' => 0, 'bytes' => 0, 'mb' => 0.0],
            'temp' => ['count' => 0, 'bytes' => 0, 'mb' => 0.0],
        ];

        $missingDbFiles = 0;

        if (Schema::hasTable('application_documents')) {
            $docs = ApplicationDocument::query()->whereNull('deleted_at')->get(['type', 'disk', 'path', 'size_bytes']);
            foreach ($docs as $doc) {
                $bucket = match ($doc->type?->value ?? (string) $doc->type) {
                    'photo_submitted', 'photo_face_to_face' => 'photos',
                    'photo_enhanced' => 'enhanced_photos',
                    'signature' => 'signatures',
                    default => 'documents',
                };
                $breakdown[$bucket]['count']++;
                $breakdown[$bucket]['bytes'] += (int) $doc->size_bytes;

                if ($scanOrphans && $doc->path && ! Storage::disk($doc->disk ?: $diskName)->exists($doc->path)) {
                    $missingDbFiles++;
                }
            }
        }

        try {
            if ($disk->exists('private/print-jobs')) {
                foreach ($disk->allFiles('private/print-jobs') as $file) {
                    $breakdown['print_pdfs']['count']++;
                    $breakdown['print_pdfs']['bytes'] += (int) $disk->size($file);
                }
            }
            if ($disk->exists('data-management/archives')) {
                foreach ($disk->allFiles('data-management/archives') as $file) {
                    $breakdown['archives']['count']++;
                    $breakdown['archives']['bytes'] += (int) $disk->size($file);
                }
            }
            foreach (['tmp', 'print-temp'] as $tmpDir) {
                if ($disk->exists($tmpDir)) {
                    foreach ($disk->allFiles($tmpDir) as $file) {
                        $breakdown['temp']['count']++;
                        $breakdown['temp']['bytes'] += (int) $disk->size($file);
                    }
                }
            }
        } catch (Throwable) {
            // Keep summary resilient if disk is temporarily unavailable
        }

        $logFiles = glob(storage_path('logs/*.log')) ?: [];
        foreach ($logFiles as $lf) {
            if (is_file($lf)) {
                $breakdown['logs']['count']++;
                $breakdown['logs']['bytes'] += (int) filesize($lf);
            }
        }

        $totalBytes = 0;
        foreach ($breakdown as $k => $row) {
            $breakdown[$k]['mb'] = round($row['bytes'] / (1024 * 1024), 2);
            $totalBytes += $row['bytes'];
        }

        $limitMb = max(10, (int) (Setting::getValue('storage.file_limit_mb', ['value' => 512])['value'] ?? 512));
        $usedMb = round($totalBytes / (1024 * 1024), 2);
        $percent = round(min(100, ($usedMb / $limitMb) * 100), 1);

        $band = 'ok';
        if ($percent >= 95) {
            $band = 'critical';
        } elseif ($percent >= 85) {
            $band = 'warning';
        } elseif ($percent >= 70) {
            $band = 'notice';
        }

        $orphans = $scanOrphans ? $this->findOrphanFiles($diskName) : [];

        return [
            'disk' => $diskName,
            'used_bytes' => $totalBytes,
            'used_mb' => $usedMb,
            'limit_mb' => $limitMb,
            'percent' => $percent,
            'band' => $band,
            'upload_blocked' => $percent >= 95,
            'ephemeral_warning' => app()->isProduction() && $diskName === 'local',
            'breakdown' => $breakdown,
            'orphans' => $orphans,
            'missing_db_files' => $missingDbFiles,
            'table_watch' => $this->tableWatch(),
        ];
    }

    public function isUploadBlocked(): bool
    {
        return $this->summary()['upload_blocked'];
    }

    /**
     * @return list<string>
     */
    public function findOrphanFiles(?string $diskName = null): array
    {
        $disk = Storage::disk($diskName ?: $this->diskName());
        $orphans = [];

        $knownDocPaths = Schema::hasTable('application_documents')
            ? ApplicationDocument::query()->pluck('path')->flip()->all()
            : [];
        $knownPrintPaths = Schema::hasTable('print_jobs')
            ? PrintJob::query()->whereNotNull('file_path')->pluck('file_path')->flip()->all()
            : [];

        if ($disk->exists('private/applications')) {
            foreach ($disk->allFiles('private/applications') as $file) {
                if (! isset($knownDocPaths[$file])) {
                    $orphans[] = $file;
                }
            }
        }
        if ($disk->exists('private/print-jobs')) {
            foreach ($disk->allFiles('private/print-jobs') as $file) {
                if (! isset($knownPrintPaths[$file])) {
                    $orphans[] = $file;
                }
            }
        }

        return $orphans;
    }

    /**
     * @return list<array{table: string, rows: int}>
     */
    public function tableWatch(): array
    {
        $watch = [];
        foreach (['activity_logs', 'jobs', 'sessions', 'cache', 'notification_logs'] as $table) {
            if (Schema::hasTable($table)) {
                $watch[] = [
                    'table' => $table,
                    'rows' => (int) DB::table($table)->count(),
                ];
            }
        }

        return $watch;
    }
}
