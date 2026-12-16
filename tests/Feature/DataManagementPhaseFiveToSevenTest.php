<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\ActivityLogCheckpoint;
use App\Models\DataManagementToken;
use App\Models\NotificationLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DataManagement\DataFilter;
use App\Services\DataManagement\TrashService;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataManagementPhaseFiveToSevenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    public function test_activity_log_archive_old_preserves_hash_chain_across_checkpoint(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $logger = app(ActivityLogger::class);

        $this->travel(-120)->days();
        $logger->log('auth.login', $admin);
        $logger->log('auth.logout', $admin);
        $this->travelBack();

        $logger->log('application.submitted', $admin);

        $this->assertTrue($logger->verifyChain());

        $this->artisan('activity:archive-old', ['--days' => 90])
            ->assertExitCode(0);

        $this->assertSame(1, ActivityLogCheckpoint::query()->count());
        $this->assertSame(1, ActivityLog::query()->count());
        $this->assertTrue($logger->verifyChain());

        // New log after checkpoint must also chain cleanly
        $logger->log('auth.login', $admin);
        $this->assertTrue($logger->verifyChain());
    }

    public function test_data_upkeep_and_auto_purge_commands(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $otherAdmin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $student = User::factory()->create(['role' => UserRole::Student]);

        DataManagementToken::query()->create([
            'token_hash' => hash('sha256', 'expired'),
            'actor_id' => $admin->id,
            'action' => 'trash',
            'category' => 'notifications',
            'snapshot_hash' => hash('sha256', 'snap'),
            'expires_at' => now()->subDays(10),
            'created_at' => now()->subDays(10),
        ]);

        $this->artisan('data:upkeep')->assertExitCode(0);
        $this->assertSame(0, DataManagementToken::query()->count());

        // Trash a notification log and test admin notice + auto-purge
        $log = NotificationLog::query()->create([
            'user_id' => $student->id,
            'channel' => 'email',
            'template' => 'test',
            'dedupe_key' => 'auto-purge-1',
            'status' => 'sent',
        ]);
        DB::table('notification_logs')->where('id', $log->id)->update(['created_at' => now()->subDays(60)]);

        $run = app(TrashService::class)->execute(
            $admin,
            'trash',
            'notifications',
            DataFilter::fromArray(['preset' => 'older_than_30d']),
            'Test auto-purge notice',
        );

        // Other active admin received in-app notice
        $this->assertSame(1, $otherAdmin->notifications()->count());

        // Backdate deleted_at beyond 30d hold
        DB::table('notification_logs')->where('trash_batch_id', $run->batch_id)->update([
            'deleted_at' => now()->subDays(45),
        ]);

        Setting::query()->updateOrCreate(['key' => 'trash.auto_purge_enabled'], ['value' => ['enabled' => true]]);
        config(['data_management.allow_hard_delete' => true]);

        $this->artisan('data:auto-purge')->assertExitCode(0);
        $this->assertSame(0, NotificationLog::withTrashed()->count());
    }
}
