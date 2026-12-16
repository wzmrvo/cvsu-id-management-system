<?php

namespace App\Services\DataManagement;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class StorageMeter
{
    /**
     * @return array{
     *   driver: string,
     *   used_mb: float,
     *   limit_mb: int,
     *   percent: float,
     *   band: string,
     *   tables: list<array{table: string, rows: int, size_mb: float}>
     * }
     */
    public function measure(): array
    {
        $limitMb = max(1, (int) (Setting::getValue('data.db_limit_mb')['value'] ?? 512));
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $tables = [];
        $usedBytes = 0;

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $dbName = $connection->getDatabaseName();
            $rows = DB::select(
                'SELECT table_name AS table_name, table_rows AS table_rows, (COALESCE(data_length, 0) + COALESCE(index_length, 0)) AS total_bytes
                 FROM information_schema.tables
                 WHERE table_schema = ?
                 ORDER BY total_bytes DESC',
                [$dbName]
            );

            foreach ($rows as $row) {
                $bytes = (int) ($row->total_bytes ?? 0);
                $usedBytes += $bytes;
                $tables[] = [
                    'table' => (string) $row->table_name,
                    'rows' => (int) ($row->table_rows ?? 0),
                    'size_mb' => round($bytes / (1024 * 1024), 3),
                ];
            }
        } else {
            // SQLite fallback for local dev & test environments
            $pageSizeRow = DB::selectOne('PRAGMA page_size');
            $pageCountRow = DB::selectOne('PRAGMA page_count');
            $pageSize = (int) ($pageSizeRow->page_size ?? 4096);
            $pageCount = (int) ($pageCountRow->page_count ?? 0);
            $usedBytes = $pageSize * $pageCount;

            $sqliteTables = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'");
            foreach ($sqliteTables as $t) {
                $name = (string) $t->name;
                $count = (int) DB::table($name)->count();
                $tables[] = [
                    'table' => $name,
                    'rows' => $count,
                    'size_mb' => round(($count * 512) / (1024 * 1024), 4),
                ];
            }

            usort($tables, fn (array $a, array $b): int => $b['rows'] <=> $a['rows']);
        }

        $usedMb = round($usedBytes / (1024 * 1024), 2);
        $percent = min(100.0, round(($usedMb / $limitMb) * 100, 1));

        $band = match (true) {
            $percent >= 90.0 => 'critical',
            $percent >= 70.0 => 'warning',
            default => 'normal',
        };

        return [
            'driver' => $driver,
            'used_mb' => $usedMb,
            'limit_mb' => $limitMb,
            'percent' => $percent,
            'band' => $band,
            'tables' => $tables,
        ];
    }
}
