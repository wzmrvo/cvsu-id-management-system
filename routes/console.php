<?php

use App\Models\Setting;
use App\Services\DataManagement\ActivityLogMaintenance;
use App\Services\DataManagement\DataFilter;
use App\Services\DataManagement\TrashCategoryRegistry;
use App\Services\DataManagement\UpkeepService;
use App\Services\SystemHealthService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('activity:archive-old {--days=90} {--dry-run}', function (ActivityLogMaintenance $maintenance) {
    $days = max(1, (int) $this->option('days'));
    $filter = DataFilter::fromArray([
        'preset' => 'date_range',
        'date_to' => now('Asia/Manila')->subDays($days)->format('Y-m-d'),
    ]);

    if ($this->option('dry-run')) {
        $preview = $maintenance->preview('trash', $filter, $days);
        $this->info("Dry run: {$preview['total']} activity log row(s) eligible.");

        return 0;
    }

    $result = $maintenance->archiveAndPurgeOlderThan(
        filter: $filter,
        actorId: 0,
        reason: "Scheduled archive-old (--days={$days})",
        batchId: (string) Str::uuid(),
        floorDays: $days,
    );

    $this->info("Archived and purged {$result['total']} activity log row(s).");

    return 0;
})->purpose('Archive and contiguously purge old activity_logs with a hash-chain checkpoint');

Artisan::command('data:upkeep', function (UpkeepService $upkeep) {
    $counts = $upkeep->run();
    $this->info('Data upkeep completed: '.json_encode($counts));

    return 0;
})->purpose('Clean expired sessions, tokens, failed jobs, and temp files');

Artisan::command('data:auto-purge', function (TrashCategoryRegistry $registry) {
    if (! (bool) (Setting::getValue('trash.auto_purge_enabled')['enabled'] ?? false)) {
        $this->info('Auto-purge is disabled in settings.');

        return 0;
    }

    if (! config('data_management.allow_hard_delete')) {
        $this->warn('Auto-purge skipped: ALLOW_DATA_HARD_DELETE=false.');

        return 0;
    }

    if (app()->isProduction() && ! config('data_management.allow_destructive_in_production')) {
        $this->warn('Auto-purge skipped in production: ALLOW_DESTRUCTIVE_IN_PRODUCTION=false.');

        return 0;
    }

    $holdDays = max(1, (int) (Setting::getValue('trash.hold_days')['value'] ?? 30));
    $cutoff = now()->subDays($holdDays);
    $totalPurged = 0;

    foreach ($registry->all() as $key => $category) {
        if ($key === 'upkeep') {
            continue;
        }
        $expiredBatches = [];
        $tables = method_exists($category, 'allTables') ? $category->allTables() : [$category->primaryTable()];

        foreach ($tables as $table) {
            $batches = DB::table($table)
                ->whereNotNull('deleted_at')
                ->where('deleted_at', '<', $cutoff)
                ->whereNotNull('trash_batch_id')
                ->distinct()
                ->pluck('trash_batch_id')
                ->all();
            $expiredBatches = array_values(array_unique(array_merge($expiredBatches, $batches)));
        }

        foreach ($expiredBatches as $batchId) {
            $res = $category->execute(
                'purge',
                DataFilter::fromArray(['preset' => 'batch_id', 'batch_id' => (string) $batchId]),
                0,
                "Auto-purge after {$holdDays}d hold",
                (string) Str::uuid(),
            );
            $totalPurged += (int) ($res['total'] ?? 0);
        }
    }

    $this->info("Auto-purge completed: {$totalPurged} record(s) permanently purged.");

    return 0;
})->purpose('Permanently purge trashed records older than trash.hold_days when enabled');

Artisan::command('files:migrate-disk {from} {to} {--dry-run}', function () {
    $from = (string) $this->argument('from');
    $to = (string) $this->argument('to');
    $dryRun = (bool) $this->option('dry-run');

    $sourceDisk = Storage::disk($from);
    $targetDisk = Storage::disk($to);

    $files = $sourceDisk->allFiles('private');
    $copied = 0;
    $verified = 0;

    foreach ($files as $path) {
        if ($dryRun) {
            $copied++;

            continue;
        }
        $bytes = $sourceDisk->get($path);
        if ($bytes === null) {
            continue;
        }
        $srcHash = hash('sha256', $bytes);
        $targetDisk->put($path, $bytes);
        $dstBytes = $targetDisk->get($path);
        if ($dstBytes !== null && hash('sha256', $dstBytes) === $srcHash) {
            $verified++;
        }
        $copied++;
    }

    $this->info(($dryRun ? '[Dry Run] ' : '')."Scanned {$copied} file(s) from '{$from}' to '{$to}'; verified checksums: {$verified}.");

    return 0;
})->purpose('Copy private application/print files between configured storage disks with SHA-256 verification');

Schedule::call(fn () => SystemHealthService::recordSchedulerHeartbeat())->everyMinute();
Schedule::command('notifications:send-reminders')->dailyAt('08:00');
Schedule::command('data:upkeep')->dailyAt('02:30');
Schedule::command('data:auto-purge')->dailyAt('03:00');
