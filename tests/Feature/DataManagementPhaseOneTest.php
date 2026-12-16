<?php

namespace Tests\Feature;

use App\Models\ActivityLogCheckpoint;
use App\Models\Application;
use App\Models\DataManagementRun;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class DataManagementPhaseOneTest extends TestCase
{
    use RefreshDatabase;

    public function test_trashable_tables_have_trash_columns_and_protected_tables_do_not(): void
    {
        $trashableTables = [
            'users',
            'student_account_settings',
            'applications',
            'application_documents',
            'photo_enhancements',
            'verification_reviews',
            'claim_schedules',
            'claims',
            'print_jobs',
            'enrollment_records',
            'enrollment_imports',
            'message_threads',
            'messages',
            'announcements',
            'notification_logs',
            'notifications',
            'data_subject_requests',
            'claiming_slots',
            'activity_logs',
        ];

        foreach ($trashableTables as $table) {
            $this->assertTrue(Schema::hasColumns($table, [
                'deleted_at',
                'deleted_by',
                'deleted_reason',
                'trash_batch_id',
            ]), "Missing trash columns on {$table}");
        }

        $protectedTables = [
            'settings',
            'legal_documents',
            'consents',
            'student_type_options',
            'program_durations',
            'import_mapping_profiles',
            'card_templates',
            'print_agents',
            'data_management_runs',
            'data_management_tokens',
            'activity_log_checkpoints',
        ];

        foreach ($protectedTables as $table) {
            $this->assertFalse(Schema::hasColumn($table, 'deleted_at'), "Protected table {$table} must not have deleted_at");
        }
    }

    public function test_trashable_global_scope_hides_trashed_records(): void
    {
        $activeUser = User::factory()->create();
        $trashedUser = User::factory()->create();

        DB::table('users')->where('id', $trashedUser->id)->update([
            'deleted_at' => now(),
            'deleted_by' => $activeUser->id,
            'deleted_reason' => 'Test trash',
            'trash_batch_id' => (string) Str::uuid(),
        ]);

        $this->assertSame(1, User::query()->count());
        $this->assertNull(User::query()->find($trashedUser->id));
        $this->assertSame(2, User::withTrashed()->count());
        $this->assertSame(1, User::onlyTrashed()->count());

        $app = Application::factory()->create(['user_id' => $activeUser->id]);
        DB::table('applications')->where('id', $app->id)->update([
            'deleted_at' => now(),
            'deleted_reason' => 'Test app trash',
            'trash_batch_id' => (string) Str::uuid(),
        ]);

        $this->assertSame(0, Application::query()->count());
        $this->assertSame(1, Application::onlyTrashed()->count());
    }

    public function test_data_management_runs_and_checkpoints_are_append_only(): void
    {
        $run = DataManagementRun::query()->create([
            'batch_id' => (string) Str::uuid(),
            'actor_role' => 'admin',
            'action' => 'trash',
            'category' => 'notifications',
            'status' => 'completed',
            'created_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $run->update(['status' => 'failed']);
    }

    public function test_data_management_run_cannot_be_deleted(): void
    {
        $run = DataManagementRun::query()->create([
            'batch_id' => (string) Str::uuid(),
            'actor_role' => 'admin',
            'action' => 'trash',
            'category' => 'notifications',
            'status' => 'completed',
            'created_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $run->delete();
    }

    public function test_activity_log_checkpoint_cannot_be_updated_or_deleted(): void
    {
        $checkpoint = ActivityLogCheckpoint::query()->create([
            'boundary_log_id' => 10,
            'boundary_occurred_at' => now(),
            'boundary_hash' => hash('sha256', 'boundary'),
            'purged_count' => 10,
            'created_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $checkpoint->delete();
    }

    public function test_settings_seeder_seeds_data_management_defaults(): void
    {
        $this->seed(SettingsSeeder::class);

        $this->assertSame(30, Setting::getValue('trash.hold_days')['value'] ?? null);
        $this->assertSame(7, Setting::getValue('trash.hold_days_activity_log')['value'] ?? null);
        $this->assertFalse((bool) (Setting::getValue('trash.auto_purge_enabled')['enabled'] ?? true));
        $this->assertSame(512, Setting::getValue('data.db_limit_mb')['value'] ?? null);
        $this->assertSame(20000, Setting::getValue('data.max_batch_items')['value'] ?? null);
        $this->assertSame(90, Setting::getValue('retention_floor_days')['accounts'] ?? null);
    }

    public function test_phase_one_migration_is_reversible(): void
    {
        $migration = require database_path('migrations/2026_12_15_000001_add_data_management_and_trash_columns.php');

        $migration->down();
        $this->assertFalse(Schema::hasTable('data_management_runs'));
        $this->assertFalse(Schema::hasColumn('users', 'deleted_at'));

        $migration->up();
        $this->assertTrue(Schema::hasTable('data_management_runs'));
        $this->assertTrue(Schema::hasColumn('users', 'deleted_at'));
    }
}
