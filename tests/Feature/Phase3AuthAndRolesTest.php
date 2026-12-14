<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3AuthAndRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_redirect_to_sign_in(): void
    {
        $this->get('/student/dashboard')->assertRedirect('/sign-in');
        $this->get('/registrar')->assertRedirect('/sign-in');
        $this->get('/admin')->assertRedirect('/sign-in');
    }

    public function test_prototype_route_is_removed(): void
    {
        $this->get('/prototype')->assertNotFound();
    }

    public function test_student_cannot_access_registrar_or_admin_routes(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/student/dashboard')->assertOk();
        $this->actingAs($student)->get('/registrar')->assertForbidden();
        $this->actingAs($student)->get('/admin')->assertForbidden();
    }

    public function test_registrar_cannot_access_admin_or_student_routes(): void
    {
        $registrar = User::factory()->registrar()->create();

        $this->actingAs($registrar)->get('/registrar')->assertOk();
        $this->actingAs($registrar)->get('/admin')->assertForbidden();
        $this->actingAs($registrar)->get('/student/dashboard')->assertForbidden();
    }

    public function test_inactive_or_pending_staff_cannot_sign_in(): void
    {
        $inactive = User::factory()->create([
            'email' => 'inactive@cvsu.edu.ph',
            'is_active' => false,
        ]);

        $this->post('/sign-in', [
            'email' => $inactive->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $pendingStaff = User::factory()->registrar(ApprovalStatus::Pending)->create([
            'email' => 'pending.staff@cvsu.edu.ph',
        ]);

        $this->post('/sign-in', [
            'email' => $pendingStaff->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registration_enforces_cvsu_domain_and_prevents_admin_escalation(): void
    {
        $this->post('/create-account', [
            'account_type' => 'student',
            'student_number' => '20260001',
            'student_type_code' => 'new_freshman',
            'name' => 'Outside User',
            'email' => 'user@gmail.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'agreed' => '1',
            'identity_declaration' => '1',
        ])->assertSessionHasErrors('email');

        $this->post('/create-account', [
            'account_type' => 'admin',
            'name' => 'Hacker',
            'email' => 'hacker@cvsu.edu.ph',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'agreed' => '1',
        ])->assertSessionHasErrors('account_type');

        $this->post('/create-account', [
            'account_type' => 'staff',
            'employee_id' => 'EMP-999',
            'name' => 'New Staff',
            'email' => 'new.staff@cvsu.edu.ph',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'agreed' => '1',
            'consents' => ['acceptable_use' => '1'],
        ])->assertRedirect('/create-account');

        $staff = User::query()->where('email', 'new.staff@cvsu.edu.ph')->firstOrFail();
        $this->assertSame(UserRole::Registrar, $staff->role);
        $this->assertSame(ApprovalStatus::Pending, $staff->approval_status);
        $this->assertFalse($staff->is_active);
        $this->assertGuest();
    }

    public function test_student_cannot_view_another_students_application_via_policy(): void
    {
        $studentA = User::factory()->create();
        $studentB = User::factory()->create();
        $applicationB = Application::factory()->create(['user_id' => $studentB->id]);

        $this->assertTrue($studentB->can('view', $applicationB));
        $this->assertFalse($studentA->can('view', $applicationB));
    }

    public function test_authenticated_users_visiting_sign_in_redirect_to_role_dashboard_without_loop(): void
    {
        $student = User::factory()->create();
        $registrar = User::factory()->registrar()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($student)->get('/sign-in')->assertRedirect('/student/dashboard');
        $this->actingAs($registrar)->get('/sign-in')->assertRedirect('/registrar');
        $this->actingAs($admin)->get('/sign-in')->assertRedirect('/admin');
    }
}
