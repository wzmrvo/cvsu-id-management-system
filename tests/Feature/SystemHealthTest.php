<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\SystemHealthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SystemHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_non_pii_system_status(): void
    {
        Cache::forget(SystemHealthService::HEARTBEAT_CACHE_KEY);

        $response = $this->getJson(route('health'));

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'app',
                'db',
                'queues' => ['pending', 'failed'],
                'scheduler_heartbeat',
                'last_mail',
                'disk_free_percent',
                'ephemeral_storage_warning',
            ])
            ->assertJson([
                'status' => 'ok',
                'app' => 'ok',
                'db' => 'ok',
                'last_mail' => 'test mode',
            ]);
    }

    public function test_scheduler_heartbeat_records_timestamp_and_shows_on_admin_dashboard(): void
    {
        SystemHealthService::recordSchedulerHeartbeat();

        $health = $this->getJson(route('health'))->assertOk()->json();
        $this->assertNotNull($health['scheduler_heartbeat']);

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('System health')
            ->assertSee('Green · Active');
    }

    public function test_admin_can_retry_and_clear_failed_jobs(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'TestJob']),
            'exception' => 'RuntimeException: Test failure',
            'failed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Retry failed')
            ->assertSee('Clear failed');

        Artisan::shouldReceive('call')->with('queue:retry', ['id' => ['all']])->once()->andReturn(0);
        $this->actingAs($admin)
            ->post(route('admin.system.failed-jobs.retry'))
            ->assertRedirect();

        Artisan::shouldReceive('call')->with('queue:flush')->once()->andReturn(0);
        $this->actingAs($admin)
            ->post(route('admin.system.failed-jobs.clear'))
            ->assertRedirect();

        $this->assertDatabaseHas('activity_logs', ['action' => 'system.failed_jobs_retried']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'system.failed_jobs_cleared']);
    }
}
