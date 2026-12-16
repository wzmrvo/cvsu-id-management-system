<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DataManagementRun;
use App\Models\NotificationLog;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DataManagementPhaseFourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    public function test_non_admins_cannot_access_data_management_routes(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);
        $registrar = User::factory()->create(['role' => UserRole::Registrar]);

        foreach ([$student, $registrar] as $user) {
            $this->actingAs($user)->get(route('admin.data.overview'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.data.trash'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.data.preview'), [
                'category' => 'notifications',
                'action' => 'trash',
            ])->assertForbidden();
        }
    }

    public function test_admin_can_render_data_management_pages_and_complete_wizard_flow(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'password' => Hash::make('AdminPass123!'),
        ]);
        $student = User::factory()->create(['role' => UserRole::Student]);

        NotificationLog::query()->create([
            'user_id' => $student->id,
            'channel' => 'email',
            'template' => 'status_update',
            'dedupe_key' => 'dm-p4-1',
            'status' => 'sent',
        ]);
        DB::table('notification_logs')->update(['created_at' => now()->subDays(60)]);

        $this->actingAs($admin)->get(route('admin.data.overview'))->assertOk();
        $this->actingAs($admin)->get(route('admin.data.trash'))->assertOk();
        $this->actingAs($admin)->get(route('admin.data.activity'))->assertOk();
        $this->actingAs($admin)->get(route('admin.data.history'))->assertOk();
        $this->actingAs($admin)->get(route('admin.data.settings'))->assertOk();

        // Step 1-2: Preview
        $previewRes = $this->actingAs($admin)->postJson(route('admin.data.preview'), [
            'category' => 'notifications',
            'action' => 'trash',
            'preset' => 'older_than_30d',
        ]);
        $previewRes->assertOk()->assertJsonPath('total', 1);
        $snapshotHash = $previewRes->json('snapshot_hash');

        // Step 4-5: Confirm with wrong password fails
        $this->actingAs($admin)->postJson(route('admin.data.confirm'), [
            'category' => 'notifications',
            'action' => 'trash',
            'preset' => 'older_than_30d',
            'snapshot_hash' => $snapshotHash,
            'password' => 'WrongPassword',
            'typed_phrase' => 'TRASH 1',
        ])->assertStatus(422);

        // Step 4-5: Confirm with valid password & phrase
        $confirmRes = $this->actingAs($admin)->postJson(route('admin.data.confirm'), [
            'category' => 'notifications',
            'action' => 'trash',
            'preset' => 'older_than_30d',
            'snapshot_hash' => $snapshotHash,
            'password' => 'AdminPass123!',
            'typed_phrase' => 'TRASH 1',
        ]);
        $confirmRes->assertOk();
        $token = $confirmRes->json('token');

        // Step 6: Execute
        $execRes = $this->actingAs($admin)->postJson(route('admin.data.execute'), [
            'token' => $token,
            'reason' => 'Phase 4 wizard test',
        ]);
        $execRes->assertOk()->assertJsonPath('status', 'completed');

        $this->assertSame(0, NotificationLog::query()->count());
        $this->assertSame(1, NotificationLog::onlyTrashed()->count());
        $this->assertSame(1, DataManagementRun::query()->where('status', 'completed')->count());

        // Reusing token must fail
        $this->actingAs($admin)->postJson(route('admin.data.execute'), [
            'token' => $token,
            'reason' => 'Replay attempt',
        ])->assertStatus(422);
    }
}
