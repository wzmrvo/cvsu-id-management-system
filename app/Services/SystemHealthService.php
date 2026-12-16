<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemHealthService
{
    public const string HEARTBEAT_CACHE_KEY = 'scheduler:heartbeat';

    public static function recordSchedulerHeartbeat(): void
    {
        Cache::put(self::HEARTBEAT_CACHE_KEY, now()->toIso8601String(), now()->addMinutes(15));
    }

    /**
     * Collect non-PII system health metrics for `/health` and the admin dashboard.
     *
     * @return array{
     *     status: string,
     *     app: string,
     *     db: string,
     *     queues: array{pending: int, failed: int},
     *     scheduler_heartbeat: ?string,
     *     scheduler_state: string,
     *     last_mail: string,
     *     disk_free_percent: float,
     *     ephemeral_storage_warning: bool
     * }
     */
    public function summary(): array
    {
        $dbOk = true;
        $pendingJobs = 0;
        $failedJobs = 0;
        $lastMail = $this->isTestMailMode() ? 'test mode' : 'none yet';

        try {
            DB::connection()->getPdo();
            DB::select('select 1');

            if (Schema::hasTable('jobs')) {
                $pendingJobs = (int) DB::table('jobs')->count();
            }
            if (Schema::hasTable('failed_jobs')) {
                $failedJobs = (int) DB::table('failed_jobs')->count();
            }
            if (! $this->isTestMailMode() && Schema::hasTable('notification_logs')) {
                $latestSent = DB::table('notification_logs')
                    ->where('status', 'sent')
                    ->orderByDesc('id')
                    ->value('sent_at');
                if ($latestSent !== null) {
                    $lastMail = (string) $latestSent;
                }
            }
        } catch (Throwable) {
            $dbOk = false;
        }

        $heartbeat = Cache::get(self::HEARTBEAT_CACHE_KEY);
        $heartbeatStr = is_string($heartbeat) && $heartbeat !== '' ? $heartbeat : null;

        $schedulerState = 'amber';
        if ($heartbeatStr !== null) {
            $ageMinutes = now()->diffInMinutes(Carbon::parse($heartbeatStr), true);
            $schedulerState = $ageMinutes <= 5 ? 'green' : 'amber';
        }

        $diskFreePct = 0.0;
        $storageDir = storage_path();
        $totalBytes = @disk_total_space($storageDir);
        $freeBytes = @disk_free_space($storageDir);
        if (is_numeric($totalBytes) && $totalBytes > 0 && is_numeric($freeBytes)) {
            $diskFreePct = round(($freeBytes / $totalBytes) * 100, 1);
        }

        $ephemeralWarning = app()->isProduction() && config('filesystems.default') === 'local';

        return [
            'status' => $dbOk ? 'ok' : 'degraded',
            'app' => 'ok',
            'db' => $dbOk ? 'ok' : 'error',
            'queues' => [
                'pending' => $pendingJobs,
                'failed' => $failedJobs,
            ],
            'scheduler_heartbeat' => $heartbeatStr,
            'scheduler_state' => $schedulerState,
            'last_mail' => $lastMail,
            'disk_free_percent' => $diskFreePct,
            'ephemeral_storage_warning' => $ephemeralWarning,
        ];
    }

    private function isTestMailMode(): bool
    {
        return config('mail.default') === 'log' || ! (bool) config('mail.allow_real', true);
    }
}
