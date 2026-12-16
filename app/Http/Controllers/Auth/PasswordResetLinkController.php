<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Auth\EmailOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly EmailOtpService $otpService,
    ) {}

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $email = Str::lower($request->string('email')->toString());
        $throttleKey = 'pw-reset|'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors(['email' => "Please wait {$seconds} seconds before requesting another code."]);
        }
        RateLimiter::hit($throttleKey, 60);

        $user = User::query()->where('email', $email)->where('is_active', true)->first();
        if ($user !== null) {
            try {
                $this->otpService->send($user, 'forgot_password');
            } catch (\Throwable $e) {
                return back()->withErrors(['email' => 'Could not send verification code email right now. Please check mail configuration.']);
            }
        }

        $this->activityLogger->log(
            'auth.password_reset_requested',
            $user,
            $user,
            ['email_hash' => hash('sha256', $email)],
            $request->ip(),
            $request->userAgent(),
        );

        return redirect()->route('password.code.form', ['email' => $email])
            ->with('status', 'If your account exists, a 6-digit verification code has been sent to your email.');
    }
}
