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

    public function test_student_types_module_is_removed_and_managed_inside_registrar_student_accounts(): void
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
            'program' => 'Bachelor of Science in Information Technology',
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

        // Standalone student-types module routes are removed
        $this->actingAs($registrar)->get('/registrar/student-types')->assertNotFound();
        $this->actingAs($admin)->get('/admin/student-types')->assertNotFound();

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

        // Registrar sidebar omits removed Student types link; Registrar Student Accounts exposes editable dropdown
        $this->actingAs($registrar)->get(route('registrar.students'))
            ->assertOk()
            ->assertDontSee('/registrar/student-types')
            ->assertSee('202499100')
            ->assertSee('Irregular · Pending confirmation')
            ->assertSee('name="student_type_code"', false)
            ->assertSee('name="irregular_reason_code"', false)
            ->assertDontSee('Secret Guardian')
            ->assertDontSee('09171234567');

        // Saving unconfirmed irregular classification via Registrar Student Accounts confirms it & unblocks printing
        $this->actingAs($registrar)->post(route('registrar.students.update', $setting), [
            'academic_status' => 'enrolled',
            'student_type_code' => 'irregular',
            'irregular_reason_code' => 'transferee',
        ])->assertRedirect();

        $this->assertNotNull($setting->fresh()->type_confirmed_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'student.type_confirmed']);
        Notification::assertSentTo($studentUser, StudentTypeDecisionNotification::class);

        $eligibilityAfter = app(EligibilityService::class)->check('202499100');
        $this->assertNotSame('blocked', $eligibilityAfter['status']);

        // Registrar can switch student from Irregular to Regular (clears irregular_reason_code & logs change)
        $this->actingAs($registrar)->post(route('registrar.students.update', $setting), [
            'academic_status' => 'enrolled',
            'student_type_code' => 'regular',
            'irregular_reason_code' => 'transferee',
        ])->assertRedirect();

        $fresh = $setting->fresh();
        $this->assertSame('regular', $fresh->student_type_code);
        $this->assertNull($fresh->irregular_reason_code);
        $this->assertDatabaseHas('activity_logs', ['action' => 'student.type_changed']);
        $this->assertDatabaseHas('student_account_changes', [
            'student_account_setting_id' => $setting->id,
            'field' => 'student_type_code',
            'new_value' => 'regular',
        ]);
    }

    public function test_official_cvsu_program_dropdown_renders_across_application_records_and_students(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);
        $registrar = User::factory()->registrar()->create();

        foreach ([
            [$student, '/student/application'],
            [$registrar, '/registrar/records'],
            [$registrar, '/registrar/students'],
        ] as [$user, $url]) {
            $this->actingAs($user)->get($url)
                ->assertOk()
                ->assertSee('College of Engineering and Information Technology (CEIT)')
                ->assertSee('Bachelor of Science in Information Technology')
                ->assertSee('Bachelor of Science in Nursing')
                ->assertSee('Doctor of Veterinary Medicine')
                ->assertSee('Bachelor of Science in Criminology');
        }
    }
}
