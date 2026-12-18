<?php

namespace App\Services\DataManagement\Categories;

use App\Services\DataManagement\DataFilter;
use App\Services\DataManagement\UpkeepService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpkeepCategory extends BaseTrashCategory
{
    public function __construct(private readonly UpkeepService $upkeep) {}

    public function key(): string
    {
        return 'upkeep';
    }

    public function label(): string
    {
        return 'Clear Temporary Data (Expired Sessions, Tokens & Temp Files)';
    }

    public function description(): string
    {
        return 'Safe cleanup of expired sessions, password reset tokens, expired data tokens, old failed jobs, and temp files.';
    }

    public function primaryTable(): string
    {
        return 'sessions';
    }

    public function retentionFloorDays(): int
    {
        return 0;
    }

    public function preview(string $action, DataFilter $filter, int $actorId): array
    {
        $lifetimeSeconds = max(60, (int) config('session.lifetime', 120) * 60);
        $expiredSessions = Schema::hasTable('sessions')
            ? DB::table('sessions')->where('last_activity', '<', now()->timestamp - $lifetimeSeconds)->count()
            : 0;
        $expiredReset = Schema::hasTable('password_reset_tokens')
            ? DB::table('password_reset_tokens')->where('created_at', '<', now()->subHours(24))->count()
            : 0;
        $expiredDm = Schema::hasTable('data_management_tokens')
            ? DB::table('data_management_tokens')->where('expires_at', '<', now()->subDays(7))->count()
            : 0;
        $failedJobs = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')->where('failed_at', '<', now()->subDays(30))->count()
            : 0;

        $total = $expiredSessions + $expiredReset + $expiredDm + $failedJobs;

        return [
            'counts' => [
                'expired_sessions' => $expiredSessions,
                'expired_password_tokens' => $expiredReset,
                'expired_dm_tokens' => $expiredDm,
                'old_failed_jobs' => $failedJobs,
            ],
            'excluded' => [],
            'excluded_reasons' => [],
            'samples' => [],
            'estimated_bytes' => $total * 512,
            'total' => $total,
        ];
    }

    public function execute(string $action, DataFilter $filter, int $actorId, string $reason, string $batchId): array
    {
        $counts = $this->upkeep->run();

        return [
            'affected' => $counts,
            'total' => array_sum($counts),
        ];
    }
}
