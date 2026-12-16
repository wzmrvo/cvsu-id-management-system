<x-layouts.auth title="Verify 6-digit code">
    <h1 class="text-2xl font-semibold tracking-tight">Enter 6-digit reset code</h1>
    <p class="mt-1 text-sm text-gray-500">Enter the 6-digit verification code sent to your CvSU email and choose a new password.</p>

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
            Development mode: <code>MAIL_MAILER=log</code> is active, so the 6-digit code is logged in <code>storage/logs/laravel.log</code>.
        </div>
    @endif

    <form method="POST" action="{{ route('password.code.verify') }}" class="mt-6 space-y-4">
        @csrf
        <x-ui.field label="CvSU email address" name="email" type="email" autocomplete="email" :value="old('email', $email)" required />
        <x-ui.field label="6-digit verification code *" name="code" type="text" inputmode="numeric" maxlength="6" placeholder="000000" required />
        <x-ui.field label="New password *" name="password" type="password" autocomplete="new-password" required />
        <x-ui.field label="Confirm new password *" name="password_confirmation" type="password" autocomplete="new-password" required />
        <x-ui.button type="submit" class="w-full" busy>Verify code &amp; reset password</x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm">
        <a href="{{ route('password.request') }}" class="font-semibold text-cvsu-green hover:underline">← Request another code</a>
    </p>
</x-layouts.auth>
