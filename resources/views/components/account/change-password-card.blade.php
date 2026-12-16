@props(['user'])

<x-ui.card title="Change password (2FA email verification)" class="mt-6">
    @if (session('password_status'))
        <x-ui.alert variant="success" class="mb-4">{{ session('password_status') }}</x-ui.alert>
    @endif

    <p class="mb-4 text-xs text-gray-600">
        For security, changing your password requires a <strong>6-digit verification code</strong> sent to <strong>{{ $user->email }}</strong>.
    </p>

    @if (! app()->isProduction() && config('mail.default') === 'log')
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-800">
            Development mode: <code>MAIL_MAILER=log</code> is active, so the 6-digit code is written to <code>storage/logs/laravel.log</code>.
        </div>
    @endif

    <form method="POST" action="{{ route('account.password.send-code') }}" class="mb-4">
        @csrf
        <x-ui.button type="submit" size="sm" variant="outline">Send 6-digit verification code</x-ui.button>
    </form>

    <form method="POST" action="{{ route('account.password.update') }}" class="grid gap-4 sm:grid-cols-2">
        @csrf
        <x-ui.field label="Current password *" name="current_password" type="password" autocomplete="current-password" required />
        <x-ui.field label="6-digit verification code *" name="code" type="text" inputmode="numeric" maxlength="6" placeholder="000000" required />
        <x-ui.field label="New password *" name="password" type="password" autocomplete="new-password" required />
        <x-ui.field label="Confirm new password *" name="password_confirmation" type="password" autocomplete="new-password" required />
        <div class="sm:col-span-2">
            <x-ui.button type="submit" busy>Update password</x-ui.button>
        </div>
    </form>
</x-ui.card>
