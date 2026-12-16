<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\EmailOtpCodeMail;
use App\Models\EnrollmentRecord;
use App\Models\User;
use Database\Seeders\LegalDocumentSeeder;
use Database\Seeders\StudentTypeOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class OtpAndGoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_6_digit_otp_flow(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => UserRole::Student,
            'email' => 'otp.student@cvsu.edu.ph',
            'password' => Hash::make('OldPassword123!'),
        ]);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Send 6-digit code')
            ->assertDontSee('Send reset link');

        $this->post(route('password.email'), ['email' => 'otp.student@cvsu.edu.ph'])
            ->assertRedirect(route('password.code.form', ['email' => 'otp.student@cvsu.edu.ph']));

        $capturedCode = null;
        Mail::assertSent(EmailOtpCodeMail::class, function (EmailOtpCodeMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return strlen($mail->code) === 6;
        });

        $this->assertNotNull($capturedCode);

        // Wrong code fails
        $this->post(route('password.code.verify'), [
            'email' => 'otp.student@cvsu.edu.ph',
            'code' => '000000',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertSessionHasErrors('code');

        // Correct 6-digit code resets password
        $this->post(route('password.code.verify'), [
            'email' => 'otp.student@cvsu.edu.ph',
            'code' => $capturedCode,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPassword123!', $user->refresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.password_reset_completed']);
    }

    public function test_change_password_with_6_digit_otp_in_profile_and_security_page(): void
    {
        Mail::fake();

        $student = User::factory()->create([
            'role' => UserRole::Student,
            'email' => 'change.pass@cvsu.edu.ph',
            'password' => Hash::make('CurrentPass123!'),
        ]);

        $this->actingAs($student)->get(route('student.profile'))
            ->assertOk()
            ->assertSee('Send 6-digit verification code');

        $this->actingAs($student)->get(route('account.security'))
            ->assertOk()
            ->assertSee('Change password (2FA email verification)');

        $this->actingAs($student)->post(route('account.password.send-code'))
            ->assertRedirect();

        $capturedCode = null;
        Mail::assertSent(EmailOtpCodeMail::class, function (EmailOtpCodeMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return true;
        });

        $this->actingAs($student)->post(route('account.password.update'), [
            'current_password' => 'CurrentPass123!',
            'code' => $capturedCode,
            'password' => 'BrandNewPass123!',
            'password_confirmation' => 'BrandNewPass123!',
        ])->assertRedirect()->assertSessionHas('password_status');

        $this->assertTrue(Hash::check('BrandNewPass123!', $student->refresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.password_changed']);
    }

    public function test_logged_in_forgot_password_6_digit_otp_in_profile_and_security_page(): void
    {
        Mail::fake();

        $student = User::factory()->create([
            'role' => UserRole::Student,
            'email' => 'forgot.inapp@cvsu.edu.ph',
            'password' => Hash::make('ForgottenPass123!'),
        ]);

        $this->actingAs($student)->get(route('student.profile'))
            ->assertOk()
            ->assertSee('Forgot password')
            ->assertSee('Send 6-digit code');

        $this->actingAs($student)->post(route('account.password.forgot.send-code'))
            ->assertRedirect()
            ->assertSessionHas('password_tab', 'forgot')
            ->assertSessionHas('forgot_password_status');

        $capturedCode = null;
        Mail::assertSent(EmailOtpCodeMail::class, function (EmailOtpCodeMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return strlen($mail->code) === 6;
        });

        $this->actingAs($student)->post(route('account.password.forgot.reset'), [
            'forgot_code' => $capturedCode,
            'forgot_password' => 'RecoveredPass123!',
            'forgot_password_confirmation' => 'RecoveredPass123!',
        ])->assertRedirect()
            ->assertSessionHas('password_tab', 'forgot')
            ->assertSessionHas('forgot_password_status');

        $this->assertTrue(Hash::check('RecoveredPass123!', $student->refresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.password_reset_via_profile']);
    }

    public function test_google_oauth_login_and_new_cvsu_student_signup(): void
    {
        $this->seed(LegalDocumentSeeder::class);
        $this->seed(StudentTypeOptionSeeder::class);

        EnrollmentRecord::factory()->create(['student_number' => '202488777']);

        $newGoogleUser = Mockery::mock(SocialiteUser::class);
        $newGoogleUser->shouldReceive('getEmail')->andReturn('new.student@cvsu.edu.ph');
        $newGoogleUser->shouldReceive('getId')->andReturn('google-uid-123');
        $newGoogleUser->shouldReceive('getName')->andReturn('New CvSU Student');

        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($newGoogleUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('auth.google.complete.form'));

        $this->post(route('auth.google.complete.store'), [
            'account_type' => 'student',
            'student_number' => '202488777',
            'student_type_code' => 'regular',
            'accept_legal_policies' => '1',
        ])->assertRedirect(route('student.dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'new.student@cvsu.edu.ph',
            'google_id' => 'google-uid-123',
            'student_number' => '202488777',
        ]);
    }
}
