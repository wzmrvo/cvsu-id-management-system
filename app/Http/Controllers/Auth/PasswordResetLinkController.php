<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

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

            return back()->withErrors(['email' => "Please wait {$seconds} seconds before requesting another reset."]);
        }
        RateLimiter::hit($throttleKey, 60);

        Password::sendResetLink(['email' => $email]);

        $this->activityLogger->log(
            'auth.password_reset_requested',
            null,
            null,
            ['email_hash' => hash('sha256', $email)],
            $request->ip(),
            $request->userAgent(),
        );

        return back()->with('status', 'If your account exists, password reset instructions have been sent.');
    }
}
