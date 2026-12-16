<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Auth\EmailOtpService;
use DomainException;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request): void {
                $user->forceFill([
                    'password' => Hash::make((string) $request->input('password')),
                    'remember_token' => Str::random(60),
                ])->save();

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                }

                event(new PasswordReset($user));

                $this->activityLogger->log(
                    'auth.password_reset_completed',
                    $user,
                    $user,
                    [],
                    $request->ip(),
                    $request->userAgent(),
                );
            },
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Your password has been reset. You can now sign in.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }

    public function showCodeForm(Request $request): View
    {
        return view('auth.reset-password-code', [
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetWithCode(Request $request, EmailOtpService $otpService): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $email = Str::lower($request->string('email')->toString());
        $user = User::query()->where('email', $email)->where('is_active', true)->first();

        if ($user === null) {
            return back()->withInput($request->only('email'))
                ->withErrors(['code' => 'Invalid email or verification code.']);
        }

        try {
            $otpService->verifyAndConsume($email, 'forgot_password', (string) $request->input('code'));
        } catch (DomainException $e) {
            return back()->withInput($request->only('email'))->withErrors(['code' => $e->getMessage()]);
        }

        $user->forceFill([
            'password' => Hash::make((string) $request->input('password')),
            'remember_token' => Str::random(60),
        ])->save();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        event(new PasswordReset($user));

        $this->activityLogger->log(
            'auth.password_reset_completed',
            $user,
            $user,
            [],
            $request->ip(),
            $request->userAgent(),
        );

        return redirect()->route('login')->with('status', 'Your password has been reset. You can now sign in.');
    }
}
