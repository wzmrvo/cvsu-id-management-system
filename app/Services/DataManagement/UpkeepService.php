<?php

namespace App\Services\DataManagement;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class UpkeepService
{
    /**
     * Run safe housekeeping (expired sessions, tokens, temp files, old failed jobs).
     *
     * @return array<string, int>
     */
    public function run(): array
    {
        $counts = [
            'expired_sessions' => 0,
            'expired_password_tokens' => 0,
            'expired_dm_tokens' => 0,
            'temp_files' => 0,
            'old_failed_jobs' => 0,
        ];

        if (Schema::hasTable('sessions')) {
            $lifetimeSeconds = max(60, (int) config('session.lifetime', 120) * 60);
            $cutoff = now()->timestamp - $lifetimeSeconds;
            $counts['expired_sessions'] = DB::table('sessions')
                ->where('last_activity', '<', $cutoff)
                ->delete();
        }

        if (Schema::hasTable('password_reset_tokens')) {
            $counts['expired_password_tokens'] = DB::table('password_reset_tokens')
                ->where('created_at', '<', now()->subHours(24))
                ->delete();
        }

        if (Schema::hasTable('data_management_tokens')) {
            $counts['expired_dm_tokens'] = DB::table('data_management_tokens')
                ->where('expires_at', '<', now()->subDays(7))
                ->delete();
        }

        if (Schema::hasTable('failed_jobs')) {
            $counts['old_failed_jobs'] = DB::table('failed_jobs')
                ->where('failed_at', '<', now()->subDays(30))
                ->delete();
        }

        foreach (['tmp', 'print-temp'] as $dir) {
            if (Storage::disk('local')->exists($dir)) {
                foreach (Storage::disk('local')->allFiles($dir) as $file) {
                    $lastModified = Storage::disk('local')->lastModified($file);
                    if ($lastModified < now()->subHours(24)->timestamp) {
                        Storage::disk('local')->delete($file);
                        $counts['temp_files']++;
                    }
                }
            }
        }

        return $counts;
    }
}
