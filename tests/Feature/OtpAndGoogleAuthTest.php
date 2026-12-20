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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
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

    public function test_google_oauth_aligns_redirect_host_and_keeps_existing_login_on_callback_host(): void
    {
        config([
            'app.url' => 'https://cvsu-id-management-system.ethiodeploy.app',
            'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'https://cvsu-id-management-system.ethiodeploy.xyz/auth/google/callback',
        ]);
        URL::forceRootUrl('https://cvsu-id-management-system.ethiodeploy.app');

        try {
            // Starting OAuth on .app while callback URI is .xyz redirects to .xyz/auth/google first
            $this->get('https://cvsu-id-management-system.ethiodeploy.app/auth/google')
                ->assertRedirect('https://cvsu-id-management-system.ethiodeploy.xyz/auth/google');

            // Existing CvSU user finishing OAuth on .xyz stays on .xyz/student/dashboard (no cross-host bounce to .app)
            $student = User::factory()->create([
                'role' => UserRole::Student,
                'email' => 'existing.student@cvsu.edu.ph',
                'is_active' => true,
            ]);

            $googleUser = Mockery::mock(SocialiteUser::class);
            $googleUser->shouldReceive('getEmail')->andReturn('existing.student@cvsu.edu.ph');
            $googleUser->shouldReceive('getId')->andReturn('google-existing-456');
            $googleUser->shouldReceive('getName')->andReturn($student->name);

            $provider = Mockery::mock();
            $provider->shouldReceive('user')->once()->andReturn($googleUser);
            Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

            $this->get('https://cvsu-id-management-system.ethiodeploy.xyz/auth/google/callback')
                ->assertRedirect('https://cvsu-id-management-system.ethiodeploy.xyz/student/dashboard');

            $this->assertAuthenticatedAs($student);
        } finally {
            URL::forceRootUrl(null);
        }
    }

    public function test_google_oauth_invalid_state_logs_warning_and_returns_clear_message(): void
    {
        Log::spy();

        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException('Invalid state'));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Your sign-in session expired or switched domains during Google login. Please click Continue with Google again.',
            ]);

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message, array $context): bool => $message === 'Google OAuth callback failed'
                && ($context['exception'] ?? null) === InvalidStateException::class)
            ->once();
    }
}
