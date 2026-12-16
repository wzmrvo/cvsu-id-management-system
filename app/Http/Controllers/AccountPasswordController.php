<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\Auth\EmailOtpService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class AccountPasswordController extends Controller
{
    public function __construct(
        private readonly EmailOtpService $otpService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function show(Request $request): View
    {
        return view('account.security', [
            'role' => $request->user()->role?->value ?? 'student',
            'user' => $request->user(),
        ]);
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $user = $request->user();
        $throttleKey = 'change-pw-otp|'.$user->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors(['code' => "Please wait {$seconds} seconds before requesting another code."]);
        }
        RateLimiter::hit($throttleKey, 60);

        try {
            $this->otpService->send($user, 'change_password');
        } catch (\Throwable $e) {
            return back()->withErrors(['code' => 'Could not send verification email right now. Please check mail configuration.']);
        }

        return back()->with('password_status', "A 6-digit verification code was sent to {$user->email}.");
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = $request->user();

        if (! Hash::check((string) $request->input('current_password'), (string) $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        try {
            $this->otpService->verifyAndConsume((string) $user->email, 'change_password', (string) $request->input('code'));
        } catch (DomainException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        $user->forceFill([
            'password' => Hash::make((string) $request->input('password')),
            'remember_token' => Str::random(60),
        ])->save();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        $this->activityLogger->log(
            'auth.password_changed',
            $user,
            $user,
            [],
            $request->ip(),
            $request->userAgent(),
        );

        return back()->with('password_status', 'Your password has been updated and other sessions were signed out.');
    }

    public function sendForgotCode(Request $request): RedirectResponse
    {
        $user = $request->user();
        $throttleKey = 'forgot-pw-inapp-otp|'.$user->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->with('password_tab', 'forgot')
                ->withErrors(['forgot_code' => "Please wait {$seconds} seconds before requesting another code."]);
        }
        RateLimiter::hit($throttleKey, 60);

        try {
            $this->otpService->send($user, 'forgot_password');
        } catch (\Throwable $e) {
            return back()
                ->with('password_tab', 'forgot')
                ->withErrors(['forgot_code' => 'Could not send verification email right now. Please check mail configuration.']);
        }

        return back()
            ->with('password_tab', 'forgot')
            ->with('forgot_password_status', "A 6-digit password reset code was sent to {$user->email}.");
    }

    public function resetForgot(Request $request): RedirectResponse
    {
        $validator = validator($request->all(), [
            'forgot_code' => ['required', 'digits:6'],
            'forgot_password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [], [
            'forgot_code' => '6-digit verification code',
            'forgot_password' => 'new password',
        ]);

        if ($validator->fails()) {
            return back()
                ->with('password_tab', 'forgot')
                ->withErrors($validator)
                ->withInput($request->except(['forgot_password', 'forgot_password_confirmation']));
        }

        $user = $request->user();

        try {
            $this->otpService->verifyAndConsume((string) $user->email, 'forgot_password', (string) $request->input('forgot_code'));
        } catch (DomainException $e) {
            return back()
                ->with('password_tab', 'forgot')
                ->withErrors(['forgot_code' => $e->getMessage()]);
        }

        $user->forceFill([
            'password' => Hash::make((string) $request->input('forgot_password')),
            'remember_token' => Str::random(60),
        ])->save();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        $this->activityLogger->log(
            'auth.password_reset_via_profile',
            $user,
            $user,
            [],
            $request->ip(),
            $request->userAgent(),
        );

        return back()
            ->with('password_tab', 'forgot')
            ->with('forgot_password_status', 'Your password has been reset via 6-digit email verification and other sessions were signed out.');
    }
}
