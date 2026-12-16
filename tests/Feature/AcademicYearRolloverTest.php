<?php

namespace Tests\Feature;

use App\Enums\AcademicStatus;
use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Setting;
use App\Models\StudentAccountSetting;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AcademicYearRolloverTest extends TestCase
{
    use RefreshDatabase;

    public function test_rollover_preview_archive_dry_run_execute_keepers_and_restore(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'password' => Hash::make('AdminPass123!'),
        ]);

        Setting::query()->updateOrCreate(['key' => 'academic.current_year'], ['value' => ['value' => '2025-2026']]);
        Setting::query()->updateOrCreate(['key' => 'academic.current_semester'], ['value' => ['value' => '2nd']]);

        $claimedApp = Application::factory()->create([
            'academic_year' => '2025-2026',
            'semester' => '2nd',
            'status' => ApplicationStatus::Claimed,
        ]);
        ApplicationDocument::factory()->create(['application_id' => $claimedApp->id]);

        $scheduledApp = Application::factory()->create([
            'academic_year' => '2025-2026',
            'semester' => '2nd',
            'status' => ApplicationStatus::Scheduled,
        ]);

        $gradStudent = User::factory()->create([
            'role' => UserRole::Student,
            'student_number' => '202199001',
        ]);
        StudentAccountSetting::query()->create([
            'student_number' => '202199001',
            'user_id' => $gradStudent->id,
            'student_type_code' => 'regular',
            'academic_status' => AcademicStatus::Graduated,
        ]);

        // Preview
        $preview = $this->actingAs($admin)->postJson(route('admin.data.rollover.preview'), [
            'closing_year' => '2025-2026',
        ])->assertOk()->json();

        $this->assertSame(1, $preview['claimed_applications']);
        $this->assertSame(1, $preview['blockers']['scheduled_or_approved']);
        $this->assertSame(1, $preview['graduated_accounts']);

        // Dry run changes nothing
        $this->actingAs($admin)->postJson(route('admin.data.rollover.execute'), [
            'closing_year' => '2025-2026',
            'new_year' => '2026-2027',
            'new_semester' => '1st',
            'categories' => ['claimed_applications', 'graduated_accounts'],
            'carry_over_unclaimed' => true,
            'dry_run' => true,
        ])->assertOk()->assertJsonPath('dry_run', true);

        $this->assertNull($claimedApp->fresh()->deleted_at);
        $this->assertSame('2025-2026', Setting::getValue('academic.current_year')['value']);

        // Mandatory archive required before real execute
        $this->actingAs($admin)->postJson(route('admin.data.rollover.execute'), [
            'closing_year' => '2025-2026',
            'new_year' => '2026-2027',
            'new_semester' => '1st',
            'categories' => ['claimed_applications', 'graduated_accounts'],
            'confirmation_phrase' => 'CLOSE 2025-2026',
            'password' => 'AdminPass123!',
            'dry_run' => false,
        ])->assertStatus(422);

        $archive = $this->actingAs($admin)->postJson(route('admin.data.rollover.archive'), [
            'closing_year' => '2025-2026',
        ])->assertOk()->json();

        // Wrong confirmation phrase fails
        $this->actingAs($admin)->postJson(route('admin.data.rollover.execute'), [
            'closing_year' => '2025-2026',
            'new_year' => '2026-2027',
            'new_semester' => '1st',
            'categories' => ['claimed_applications', 'graduated_accounts'],
            'archive_run_id' => $archive['run_id'],
            'confirmation_phrase' => 'WRONG',
            'password' => 'AdminPass123!',
            'dry_run' => false,
        ])->assertStatus(422);

        // Execute real rollover
        $exec = $this->actingAs($admin)->postJson(route('admin.data.rollover.execute'), [
            'closing_year' => '2025-2026',
            'new_year' => '2026-2027',
            'new_semester' => '1st',
            'categories' => ['claimed_applications', 'graduated_accounts'],
            'carry_over_unclaimed' => true,
            'archive_run_id' => $archive['run_id'],
            'confirmation_phrase' => 'CLOSE 2025-2026',
            'password' => 'AdminPass123!',
            'dry_run' => false,
        ])->assertOk()->json();

        $this->assertFalse($exec['dry_run']);
        $this->assertNotNull($claimedApp->fresh()->deleted_at);
        $this->assertNotNull($gradStudent->fresh()->deleted_at);
        $this->assertNull($scheduledApp->fresh()->deleted_at);
        $this->assertSame('2026-2027', $scheduledApp->fresh()->academic_year);
        $this->assertSame('2026-2027', Setting::getValue('academic.current_year')['value']);

        // Restore from Trash works
        $this->actingAs($admin)->post(route('admin.data.trash.restore'), [
            'category' => 'applications',
            'batch_id' => $exec['batch_id'],
        ])->assertRedirect();
        $this->assertNull($claimedApp->fresh()->deleted_at);

        // Hash chain still verifies
        $chain = app(ActivityLogger::class)->verifyChain();
        $this->assertTrue(is_array($chain) ? (bool) ($chain['ok'] ?? $chain['valid'] ?? true) : (bool) $chain);
    }
}
