<?php

namespace Tests\Feature;

use App\Enums\AcademicStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ClaimSchedule;
use App\Models\StudentAccountSetting;
use App\Models\User;
use App\Services\AcademicTermService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAccountsAndTermTest extends TestCase
{
    use RefreshDatabase;

    public function test_permissions_and_delete_refusal_rules_on_student_accounts(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $registrar = User::factory()->registrar()->create();

        $studentUser = User::factory()->create([
            'role' => UserRole::Student,
            'student_number' => '202499050',
        ]);
        $setting = StudentAccountSetting::query()->create([
            'student_number' => '202499050',
            'user_id' => $studentUser->id,
            'student_type_code' => 'regular',
            'academic_status' => AcademicStatus::Enrolled,
        ]);

        // Registrar can view and update academic_status + staff_notes, cannot delete
        $this->actingAs($registrar)->get('/registrar/students')->assertOk();
        $this->actingAs($registrar)->post("/registrar/students/{$setting->id}", [
            'academic_status' => 'graduated',
            'status_reason' => 'Graduated Batch 2026',
            'staff_notes' => 'Confirmed by registrar',
        ])->assertRedirect();
        $this->assertSame(AcademicStatus::Graduated, $setting->fresh()->academic_status);

        $this->actingAs($registrar)->delete("/admin/students/{$setting->id}", [
            'reason' => 'Attempt',
            'typed_confirm' => 'DELETE',
        ])->assertForbidden();

        // Admin cannot delete while an active claiming schedule exists
        $app = Application::factory()->create(['user_id' => $studentUser->id, 'student_number' => '202499050']);
        ClaimSchedule::factory()->create(['application_id' => $app->id]);
        $this->actingAs($admin)->delete("/admin/students/{$setting->id}", [
            'reason' => 'Mistake',
            'typed_confirm' => 'DELETE',
        ])->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('users', ['id' => $studentUser->id]);

        // Admin can deactivate and delete an inactive staff account to Trash
        $this->actingAs($admin)->post(route('admin.users.toggle-active', $registrar))->assertRedirect();
        $this->assertFalse($registrar->fresh()->is_active);
        $this->actingAs($admin)->delete(route('admin.users.destroy', $registrar))->assertRedirect();
        $this->assertSoftDeleted('users', ['id' => $registrar->id]);

        // Admin can delete a clean mistaken sign-up with no applications/DSRs/audit rows
        $cleanUser = User::factory()->create(['role' => UserRole::Student, 'student_number' => '202499051']);
        $cleanSetting = StudentAccountSetting::query()->create([
            'student_number' => '202499051',
            'user_id' => $cleanUser->id,
            'academic_status' => AcademicStatus::Enrolled,
        ]);

        $this->actingAs($admin)->delete("/admin/students/{$cleanSetting->id}", [
            'reason' => 'Mistaken sign-up',
            'typed_confirm' => 'DELETE',
        ])->assertRedirect();
        $this->assertSoftDeleted('users', ['id' => $cleanUser->id]);

        // Pre-existing registered student without a student_account_settings row is auto-backfilled and visible
        $legacyStudent = User::factory()->create([
            'role' => UserRole::Student,
            'name' => 'Legacy Registered Student',
            'student_number' => '202499099',
        ]);
        $this->actingAs($admin)->get('/admin/students')
            ->assertOk()
            ->assertSee('Legacy Registered Student')
            ->assertSee('202499099');
    }

    public function test_academic_term_validation_backward_confirmation_and_undo(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $termSvc = app(AcademicTermService::class);

        // Invalid year rejected
        $this->actingAs($admin)->post('/admin/academic-term/apply', [
            'academic_year' => '2026-2029',
            'semester' => '1st',
            'reason' => 'Invalid test',
        ])->assertSessionHasErrors('academic_year');

        // Forward change succeeds
        $this->actingAs($admin)->post('/admin/academic-term/apply', [
            'academic_year' => '2027-2028',
            'semester' => '1st',
            'reason' => 'New academic year',
        ])->assertRedirect();
        $this->assertSame('2027-2028', $termSvc->current()['year']);

        // Backward change requires CONFIRM
        $this->actingAs($admin)->post('/admin/academic-term/apply', [
            'academic_year' => '2026-2027',
            'semester' => '2nd',
            'reason' => 'Revert',
        ])->assertSessionHasErrors('academic_year');

        // Undo works when no new-term applications exist
        $this->actingAs($admin)->post('/admin/academic-term/undo')->assertRedirect();
        $this->assertSame('2026-2027', $termSvc->current()['year']);

        // Undo throws when no previous change remains
        $this->expectException(DomainException::class);
        $termSvc->undo($admin);
    }
}
