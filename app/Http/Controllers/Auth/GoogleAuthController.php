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
use GuzzleHttp\Exception\BadResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly ConsentService $consentService,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        if (empty(config('services.google.client_id')) || empty(config('services.google.client_secret'))) {
            return $this->sameHostRedirect($request, route('login', [], false))->withErrors([
                'email' => 'Google sign-in is not configured yet. Ask the administrator to set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET.',
            ]);
        }

        // Start OAuth on the exact host configured as the callback URI so the session state cookie matches on return.
        $parsedRedirect = parse_url((string) config('services.google.redirect', ''));
        $callbackHost = is_array($parsedRedirect) ? strtolower((string) ($parsedRedirect['host'] ?? '')) : '';
        $callbackScheme = is_array($parsedRedirect) ? strtolower((string) ($parsedRedirect['scheme'] ?? 'https')) : 'https';
        $callbackPort = is_array($parsedRedirect) && isset($parsedRedirect['port']) ? ':'.$parsedRedirect['port'] : '';

        if ($callbackHost !== '' && strtolower($request->getHost()) !== $callbackHost) {
            $redirectScheme = app()->isProduction() || $callbackScheme === 'https' ? 'https' : $callbackScheme;

            return redirect()->away("{$redirectScheme}://{$callbackHost}{$callbackPort}/auth/google");
        }

        $domain = (string) config('services.google.allowed_domain', 'cvsu.edu.ph');

        $response = Socialite::driver('google')
            ->with(['hd' => $domain, 'prompt' => 'select_account'])
            ->redirect();

        $request->session()->save();

        return $response;
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            $errorCode = $this->extractSafeOAuthErrorCode($request, $e);

            Log::warning('Google OAuth callback failed', [
                'exception' => $e::class,
                'oauth_error_code' => $errorCode,
                'host' => $request->getHost(),
                'has_code' => $request->filled('code'),
                'has_state' => $request->filled('state'),
                'has_session_state' => $request->session()->has('state'),
                'google_error' => $request->query('error'),
                'redirect_uri' => (string) config('services.google.redirect'),
            ]);

            $message = match (true) {
                $request->filled('error') => "Google sign-in was cancelled or denied. Please try again. (code: {$errorCode})",
                $e instanceof InvalidStateException => "Your sign-in session expired or switched domains during Google login. Please click Continue with Google again. (code: {$errorCode})",
                default => "Google authentication failed or could not be completed. Please try again. (code: {$errorCode})",
            };

            return $this->sameHostRedirect($request, route('login', [], false))->withErrors([
                'email' => $message,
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

                return $this->sameHostRedirect($request, route('login', [], false))->withErrors(['email' => $msg]);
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

            $intended = $request->session()->pull('url.intended');
            $target = $this->resolveSafeIntendedPath($request, is_string($intended) ? $intended : null)
                ?? $this->dashboardPathFor($existing);

            $request->session()->save();

            $this->activityLogger->log('auth.google_login', $existing, $existing, [], $request->ip(), $request->userAgent());

            return $this->sameHostRedirect($request, $target);
        }

        if (User::onlyTrashed()->where('email', $email)->exists()) {
            return $this->sameHostRedirect($request, route('login', [], false))->withErrors([
                'email' => 'This account is currently deactivated or in Trash. Please contact the administrator.',
            ]);
        }

        if (! str_ends_with($email, '@'.$allowedDomain)) {
            return $this->sameHostRedirect($request, route('login', [], false))->withErrors([
                'email' => "Please sign in with your official @{$allowedDomain} Google account.",
            ]);
        }

        $request->session()->put('google_pending_user', [
            'google_id' => $googleId,
            'email' => $email,
            'name' => $name,
        ]);
        $request->session()->save();

        return $this->sameHostRedirect($request, route('auth.google.complete.form', [], false));
    }

    public function showComplete(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('google_pending_user');
        if (! is_array($pending) || empty($pending['email'])) {
            return $this->sameHostRedirect($request, route('login', [], false))->withErrors([
                'email' => 'Your Google sign-up session expired. Please click Continue with Google again.',
            ]);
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
            return $this->sameHostRedirect($request, route('login', [], false))->withErrors([
                'email' => 'Your Google sign-up session expired. Please click Continue with Google again.',
            ]);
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
            $request->session()->save();

            return $this->sameHostRedirect($request, route('login', [], false))->with('status', 'Staff registration submitted via Google. Your account is pending administrator approval.');
        }

        Auth::login($user, false);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $request->session()->save();

        return $this->sameHostRedirect($request, route('student.dashboard', [], false));
    }

    private function dashboardPathFor(User $user): string
    {
        return match ($user->role) {
            UserRole::Admin => route('admin.dashboard', [], false),
            UserRole::Registrar => route('registrar.overview', [], false),
            default => route('student.dashboard', [], false),
        };
    }

    private function resolveSafeIntendedPath(Request $request, ?string $intended): ?string
    {
        if ($intended === null || trim($intended) === '') {
            return null;
        }

        $path = null;
        $query = '';

        if (str_starts_with($intended, '/') && ! str_starts_with($intended, '//')) {
            $parsed = parse_url($intended);
            if (! is_array($parsed)) {
                return null;
            }

            $path = '/'.ltrim((string) ($parsed['path'] ?? '/'), '/');
            $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?'.$parsed['query'] : '';
        } else {
            $parsed = parse_url($intended);
            if (! is_array($parsed)) {
                return null;
            }

            $host = strtolower((string) ($parsed['host'] ?? ''));
            if ($host === '' || $host !== strtolower($request->getHost())) {
                return null;
            }

            $path = '/'.ltrim((string) ($parsed['path'] ?? '/'), '/');
            $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?'.$parsed['query'] : '';
        }

        $normalizedPath = strtolower($path);
        $blockedExact = ['/', '/sign-in', '/create-account', '/forgot-password'];
        if (
            in_array($normalizedPath, $blockedExact, true)
            || str_starts_with($normalizedPath, '/auth/google')
            || str_starts_with($normalizedPath, '/reset-password')
        ) {
            return null;
        }

        return $path.$query;
    }

    private function extractSafeOAuthErrorCode(Request $request, Throwable $e): string
    {
        if ($request->filled('error')) {
            $sanitized = preg_replace('/[^a-z0-9_\-]/i', '', strtolower((string) $request->query('error')));

            return $sanitized !== '' && $sanitized !== null ? substr($sanitized, 0, 40) : 'access_denied';
        }

        if ($e instanceof InvalidStateException) {
            return 'invalid_state';
        }

        if ($e instanceof BadResponseException) {
            $decoded = json_decode((string) $e->getResponse()->getBody(), true);
            if (is_array($decoded) && ! empty($decoded['error']) && is_string($decoded['error'])) {
                $sanitized = preg_replace('/[^a-z0-9_\-]/i', '', strtolower($decoded['error']));
                if ($sanitized !== '' && $sanitized !== null) {
                    return substr($sanitized, 0, 40);
                }
            }
        }

        return 'oauth_error';
    }

    private function sameHostRedirect(Request $request, string $relativePath): RedirectResponse
    {
        $normalized = '/'.ltrim($relativePath, '/');
        if (str_starts_with($relativePath, 'http://') || str_starts_with($relativePath, 'https://')) {
            $normalized = $this->resolveSafeIntendedPath($request, $relativePath) ?? '/';
        }

        $useHttps = app()->isProduction()
            || $request->isSecure()
            || strtolower((string) $request->header('X-Forwarded-Proto', '')) === 'https'
            || str_starts_with(strtolower((string) config('app.url')), 'https://');

        $scheme = $useHttps ? 'https' : $request->getScheme();
        $hostWithPort = $request->getHttpHost();

        return redirect()->to("{$scheme}://{$hostWithPort}{$normalized}");
    }
}
