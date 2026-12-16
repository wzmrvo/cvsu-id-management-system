<x-layouts.auth title="Forgot password">
    <div class="inline-flex items-center gap-1.5 rounded-full border border-cvsu-green/20 bg-cvsu-green-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-cvsu-green-dark">
        2FA Email Verification · 6-Digit Code
    </div>
    <h1 class="mt-3 text-2xl font-semibold tracking-tight text-gray-900">Reset your password</h1>
    <p class="mt-1 text-sm text-gray-600">Enter your CvSU email address and we will send a 6-digit verification code to reset your password.</p>

    @if (session('status'))
        <div class="mt-4 rounded-lg border border-cvsu-green/20 bg-cvsu-green-50 px-3.5 py-2.5 text-xs font-medium text-cvsu-green-dark">
            {{ session('status') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    @if (! app()->isProduction() && config('mail.default') === 'log')
        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">
            Development mode: <code>MAIL_MAILER=log</code> is active, so the 6-digit verification code is written to <code>storage/logs/laravel.log</code>.
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-4">
        @csrf
        <x-ui.field label="CvSU email address" name="email" type="email" autocomplete="email" value="{{ old('email') }}" placeholder="name@cvsu.edu.ph" required />
        <x-ui.button type="submit" class="w-full" busy>Send 6-digit code</x-ui.button>
    </form>
    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-cvsu-green hover:underline">← Back to sign in</a></p>
</x-layouts.auth>
