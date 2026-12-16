<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AcademicStatus;
use App\Enums\ApprovalStatus;
use App\Enums\ConsentPurpose;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\EnrollmentRecord;
use App\Models\StudentAccountSetting;
use App\Models\StudentTypeOption;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Legal\ConsentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly ConsentService $consentService,
    ) {}

    public function redirect(): RedirectResponse
    {
        if (empty(config('services.google.client_id')) || empty(config('services.google.client_secret'))) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in is not configured yet. Ask the administrator to set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET.',
            ]);
        }

        $domain = (string) config('services.google.allowed_domain', 'cvsu.edu.ph');

        return Socialite::driver('google')
            ->with(['hd' => $domain, 'prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google authentication failed or was cancelled. Please try again.',
            ]);
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));
        $googleId = (string) $googleUser->getId();
        $name = trim((string) ($googleUser->getName() ?: 'CvSU User'));
        $allowedDomain = strtolower((string) config('services.google.allowed_domain', 'cvsu.edu.ph'));

        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            if (! $existing->canAccessPortal()) {
                $msg = $existing->isRegistrar() && $existing->approval_status === ApprovalStatus::Pending
                    ? 'Your staff account is pending administrator approval.'
                    : 'Your account is inactive or declined.';

                return redirect()->route('login')->withErrors(['email' => $msg]);
            }

            if ($existing->google_id === null) {
                $existing->forceFill(['google_id' => $googleId])->save();
            }

            if ($existing->email_verified_at === null) {
                $existing->forceFill(['email_verified_at' => now()])->save();
            }

            Auth::login($existing, false);
            $request->session()->regenerate();
            $existing->forceFill(['last_login_at' => now()])->save();

            $this->activityLogger->log('auth.google_login', $existing, $existing, [], $request->ip(), $request->userAgent());

            return redirect()->intended($this->dashboardRouteFor($existing));
        }

        if (! str_ends_with($email, '@'.$allowedDomain)) {
            return redirect()->route('login')->withErrors([
                'email' => "Please sign in with your official @{$allowedDomain} Google account.",
            ]);
        }

        $request->session()->put('google_pending_user', [
            'google_id' => $googleId,
            'email' => $email,
            'name' => $name,
        ]);

        return redirect()->route('auth.google.complete.form');
    }

    public function showComplete(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('google_pending_user');
        if (! is_array($pending) || empty($pending['email'])) {
            return redirect()->route('login');
        }

        return view('auth.google-complete', [
            'pending' => $pending,
            'studentTypes' => StudentTypeOption::query()->where('group', 'student_type')->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function complete(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('google_pending_user');
        if (! is_array($pending) || empty($pending['email'])) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'account_type' => ['required', 'in:student,staff'],
            'student_number' => ['nullable', 'required_if:account_type,student', 'string', 'max:32'],
            'student_type_code' => ['nullable', 'string', 'max:64'],
            'employee_id' => ['nullable', 'required_if:account_type,staff', 'string', 'max:32'],
            'accept_legal_policies' => ['required', 'accepted'],
        ]);

        $isStaff = $data['account_type'] === 'staff';
        $studentNumber = $isStaff ? null : preg_replace('/[\s-]+/', '', trim((string) ($data['student_number'] ?? '')));

        if (! $isStaff) {
            if (User::withTrashed()->where('student_number', $studentNumber)->exists()) {
                return back()->withInput()->withErrors(['student_number' => 'We could not match your record. Contact the ID Office.']);
            }

            $record = EnrollmentRecord::query()->where('student_number', $studentNumber)->first();
            if ($record === null) {
                return back()->withInput()->withErrors(['student_number' => 'Your student number was not found in official CvSU enrollment records.']);
            }
        }

        $user = User::query()->create([
            'name' => $pending['name'],
            'email' => $pending['email'],
            'google_id' => $pending['google_id'],
            'password' => Hash::make(Str::random(32)),
            'role' => $isStaff ? UserRole::Registrar : UserRole::Student,
            'approval_status' => $isStaff ? ApprovalStatus::Pending : ApprovalStatus::Approved,
            'student_number' => $studentNumber,
            'employee_id' => $isStaff ? trim((string) ($data['employee_id'] ?? '')) : null,
            'is_active' => ! $isStaff,
            'email_verified_at' => now(),
        ]);

        if (! $isStaff && $studentNumber !== null) {
            StudentAccountSetting::query()->updateOrCreate(
                ['student_number' => $studentNumber],
                [
                    'user_id' => $user->id,
                    'student_type_code' => $data['student_type_code'] ?? 'regular',
                    'academic_status' => AcademicStatus::Enrolled,
                ],
            );
        }

        $this->consentService->record(
            user: $user,
            purpose: ConsentPurpose::AccountRegistration,
            source: 'google_signup',
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        if (! $isStaff) {
            $this->consentService->record(
                user: $user,
                purpose: ConsentPurpose::IdentityDeclaration,
                source: 'google_signup',
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        }

        $request->session()->forget('google_pending_user');
        $this->activityLogger->log('auth.google_registered', $user, $user, ['role' => $user->role->value], $request->ip(), $request->userAgent());

        if ($isStaff) {
            return redirect()->route('login')->with('status', 'Staff registration submitted via Google. Your account is pending administrator approval.');
        }

        Auth::login($user, false);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('student.dashboard');
    }

    private function dashboardRouteFor(User $user): string
    {
        return match ($user->role) {
            UserRole::Admin => route('admin.dashboard'),
            UserRole::Registrar => route('registrar.overview'),
            default => route('student.dashboard'),
        };
    }
}
