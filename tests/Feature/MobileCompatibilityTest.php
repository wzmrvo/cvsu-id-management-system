<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\EnrollmentRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_pages_use_dvh_and_redesigned_create_account_flow(): void
    {
        $register = $this->get('/create-account');
        $register->assertOk();
        $register->assertSee('Choose your account type');
        $register->assertSee('min-h-dvh');
        $register->assertDontSee('calc(100vh');
        $register->assertDontSee('2026-00001');
        $register->assertDontSee('EMP-2026-001');

        $login = $this->get('/sign-in');
        $login->assertOk();
        $login->assertSee('min-h-dvh');
        $login->assertDontSee('calc(100vh');

        $forgot = $this->get('/forgot-password');
        $forgot->assertOk();
        $forgot->assertSee('min-h-dvh');
    }

    public function test_portal_pages_render_mobile_safe_markup_without_json_download(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);
        $registrar = User::factory()->registrar()->create();

        $profile = $this->actingAs($student)->get('/student/profile');
        $profile->assertOk();
        $profile->assertSee('Privacy request');
        $profile->assertDontSee('Download my data (JSON)');
        $profile->assertSee('min-h-dvh');

        $this->actingAs($student)->get('/privacy/download-my-data')->assertNotFound();

        $this->actingAs($student)->get('/student/application')->assertOk();
        $this->actingAs($student)->get('/student/schedule')->assertOk();
        $this->actingAs($registrar)->get('/registrar')->assertOk();
    }

    public function test_student_number_normalizes_spaces_and_dashes_on_registration(): void
    {
        EnrollmentRecord::factory()->create([
            'student_number' => '202400059',
            'first_name' => 'Test',
            'last_name' => 'Student',
        ]);

        $response = $this->post('/create-account', [
            'account_type' => 'student',
            'student_number' => '2024 000-59',
            'student_type_code' => 'regular',
            'name' => 'Test Student',
            'email' => 'test.normalize@cvsu.edu.ph',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'agreed' => '1',
            'identity_declaration' => '1',
        ]);

        $response->assertRedirect('/student/dashboard');
        $this->assertDatabaseHas('users', [
            'email' => 'test.normalize@cvsu.edu.ph',
            'student_number' => '202400059',
        ]);
    }

    public function test_password_fields_default_to_static_password_type_with_eye_toggle(): void
    {
        foreach (['/sign-in', '/create-account'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('type="password"', false)
                ->assertSee('data-eye-show', false)
                ->assertSee('data-eye-hide', false)
                ->assertSee('aria-label="Show password"', false);
        }
    }
}
