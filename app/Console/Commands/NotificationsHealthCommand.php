<?php

namespace App\Console\Commands;

use App\Models\NotificationLog;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationsHealthCommand extends Command
{
    protected $signature = 'notifications:health';

    protected $description = 'Show pending queue jobs, failed jobs, failed/bounced deliveries, and daily mail send count';

    public function handle(NotificationDispatcher $dispatcher): int
    {
        $pendingJobs = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
        $failedJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $queuedLogs = NotificationLog::query()->where('status', 'queued')->count();
        $failedLogs = NotificationLog::query()->where('status', 'failed')->count();
        $bouncedLogs = NotificationLog::query()->where('status', 'bounced')->count();
        $dailySent = $dispatcher->currentDailySendCount();

        $this->table(
            ['Metric', 'Count'],
            [
                ['Pending Queue Jobs', $pendingJobs],
                ['Failed Queue Jobs', $failedJobs],
                ['Queued Notification Logs', $queuedLogs],
                ['Failed Notification Logs', $failedLogs],
                ['Bounced Notification Logs', $bouncedLogs],
                ['Daily Emails Sent Today', $dailySent],
            ],
        );

        return self::SUCCESS;
    }
}
