<?php

namespace Tests\Feature;

use App\Enums\AcademicStatus;
use App\Enums\UserRole;
use App\Models\EnrollmentRecord;
use App\Models\StudentAccountSetting;
use App\Models\User;
use App\Notifications\StudentTypeDecisionNotification;
use App\Services\EligibilityService;
use Database\Seeders\StudentTypeOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrarStudentTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrar_owns_student_type_confirmation_and_admin_is_read_only(): void
    {
        $this->seed(StudentTypeOptionSeeder::class);
        Notification::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $registrar = User::factory()->registrar()->create();
        $studentUser = User::factory()->create([
            'role' => UserRole::Student,
            'student_number' => '202499100',
        ]);
        EnrollmentRecord::factory()->create([
            'student_number' => '202499100',
            'guardian_name' => 'Secret Guardian',
            'guardian_contact' => '09171234567',
        ]);

        $setting = StudentAccountSetting::query()->create([
            'student_number' => '202499100',
            'user_id' => $studentUser->id,
            'student_type_code' => 'irregular',
            'irregular_reason_code' => 'transferee',
            'declared_type_code' => 'irregular',
            'declared_reason_code' => 'transferee',
            'academic_status' => AcademicStatus::Enrolled,
        ]);

        // Admin cannot access registrar student-types queue
        $this->actingAs($admin)->get(route('registrar.student-types'))->assertForbidden();

        // Admin student accounts view shows Managed by Registrar and cannot overwrite student_type_code
        $this->actingAs($admin)->get(route('admin.students'))
            ->assertOk()
            ->assertSee('Managed by Registrar');

        $this->actingAs($admin)->post(route('admin.students.update', $setting), [
            'academic_status' => 'enrolled',
            'student_type_code' => 'regular',
        ])->assertRedirect();
        $this->assertSame('irregular', $setting->fresh()->student_type_code);

        // Unconfirmed irregular student is blocked at eligibility/print gate
        $eligibilityBefore = app(EligibilityService::class)->check('202499100');
        $this->assertSame('blocked', $eligibilityBefore['status']);

        // Registrar queue does not leak guardian or address data
        $this->actingAs($registrar)->get(route('registrar.student-types'))
            ->assertOk()
            ->assertSee('202499100')
            ->assertDontSee('Secret Guardian')
            ->assertDontSee('09171234567');

        // Registrar confirms irregular type -> student notified, eligibility unblocked
        $this->actingAs($registrar)->post(route('registrar.student-types.decide', $setting), [
            'decision' => 'confirm',
        ])->assertRedirect();

        $this->assertNotNull($setting->fresh()->type_confirmed_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'student.type_confirmed']);
        Notification::assertSentTo($studentUser, StudentTypeDecisionNotification::class);

        $eligibilityAfter = app(EligibilityService::class)->check('202499100');
        $this->assertNotSame('blocked', $eligibilityAfter['status']);
    }
}
