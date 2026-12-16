@props(['user'])

@php
    $initialTab = session('password_tab') === 'forgot' || $errors->hasAny(['forgot_code', 'forgot_password'])
        ? 'forgot'
        : 'change';
@endphp

<x-ui.card class="mt-6 overflow-hidden border border-gray-200/90 shadow-sm">
    <div
        x-data="{ tab: '{{ $initialTab }}' }"
        class="space-y-5"
    >
        {{-- Academic Security Header --}}
        <div class="flex flex-col gap-3 border-b border-gray-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full border border-cvsu-green/20 bg-cvsu-green-50 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-cvsu-green-dark">
                    Two-Factor Email Security
                </div>
                <h2 class="mt-1.5 text-base font-semibold tracking-tight text-gray-900">
                    Change password (2FA email verification)
                </h2>
                <p class="mt-0.5 text-xs text-gray-600">
                    Verified CvSU account: <span class="font-semibold text-gray-800">{{ $user->email }}</span>
                </p>
            </div>

            {{-- Mode Switcher --}}
            <div class="inline-flex w-full rounded-lg border border-gray-200 bg-gray-50 p-1 sm:w-auto" role="tablist" aria-label="Password update mode">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'change'"
                    @click="tab = 'change'"
                    :class="tab === 'change' ? 'bg-white text-cvsu-green-dark shadow-xs border border-gray-200/80' : 'text-gray-600 hover:text-gray-900 border border-transparent'"
                    class="flex-1 rounded-md px-3 py-1.5 text-xs font-semibold transition sm:flex-initial"
                >
                    Change password
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'forgot'"
                    @click="tab = 'forgot'"
                    :class="tab === 'forgot' ? 'bg-white text-cvsu-green-dark shadow-xs border border-gray-200/80' : 'text-gray-600 hover:text-gray-900 border border-transparent'"
                    class="flex-1 rounded-md px-3 py-1.5 text-xs font-semibold transition sm:flex-initial"
                >
                    Forgot password
                </button>
            </div>
        </div>

        @if (! app()->isProduction() && config('mail.default') === 'log')
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">
                Development mode: <code>MAIL_MAILER=log</code> is active, so 6-digit verification codes are written to <code>storage/logs/laravel.log</code>.
            </div>
        @endif

        {{-- TAB 1: Change Password (knows current password) --}}
        <div x-show="tab === 'change'" x-cloak class="space-y-5">
            @if (session('password_status'))
                <x-ui.alert variant="success">{{ session('password_status') }}</x-ui.alert>
            @endif

            <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-cvsu-green-dark">Step 1 · Email Verification</span>
                        <p class="mt-0.5 text-xs text-gray-600">
                            Request a 6-digit verification code sent to <strong>{{ $user->email }}</strong> before saving your new password.
                        </p>
                    </div>
                    <form method="POST" action="{{ route('account.password.send-code') }}" class="shrink-0">
                        @csrf
                        <x-ui.button type="submit" size="sm" variant="outline" busy>Send 6-digit verification code</x-ui.button>
                    </form>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <div class="mb-3">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-cvsu-green-dark">Step 2 · Update Credentials</span>
                </div>
                <form method="POST" action="{{ route('account.password.update') }}" class="grid gap-4 sm:grid-cols-2">
                    @csrf
                    <x-ui.field label="Current password *" name="current_password" type="password" autocomplete="current-password" required />
                    <x-ui.field label="6-digit verification code *" name="code" type="text" inputmode="numeric" maxlength="6" placeholder="000000" required />
                    <x-ui.field label="New password *" name="password" type="password" autocomplete="new-password" required />
                    <x-ui.field label="Confirm new password *" name="password_confirmation" type="password" autocomplete="new-password" required />
                    <div class="sm:col-span-2 flex justify-end pt-1">
                        <x-ui.button type="submit" busy>Update password</x-ui.button>
                    </div>
                </form>
            </div>
        </div>

        {{-- TAB 2: Forgot Password (does not remember current password) --}}
        <div x-show="tab === 'forgot'" x-cloak class="space-y-5">
            @if (session('forgot_password_status'))
                <x-ui.alert variant="success">{{ session('forgot_password_status') }}</x-ui.alert>
            @endif

            <div class="rounded-xl border border-cvsu-green/20 bg-cvsu-green-50/40 p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-cvsu-green-dark">Step 1 · Send 6-Digit Reset Code</span>
                        <p class="mt-0.5 text-xs text-gray-700">
                            Forgot your current password or signed in via Google? Send a 6-digit verification code to <strong>{{ $user->email }}</strong> to set a new password.
                        </p>
                    </div>
                    <form method="POST" action="{{ route('account.password.forgot.send-code') }}" class="shrink-0">
                        @csrf
                        <x-ui.button type="submit" size="sm" variant="outline" busy>Send 6-digit code</x-ui.button>
                    </form>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <div class="mb-3">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-cvsu-green-dark">Step 2 · Verify Code &amp; Reset Password</span>
                </div>
                <form method="POST" action="{{ route('account.password.forgot.reset') }}" class="grid gap-4 sm:grid-cols-2">
                    @csrf
                    <div class="sm:col-span-2">
                        <x-ui.field label="6-digit verification code *" name="forgot_code" type="text" inputmode="numeric" maxlength="6" placeholder="000000" required />
                    </div>
                    <x-ui.field label="New password *" name="forgot_password" type="password" autocomplete="new-password" required />
                    <x-ui.field label="Confirm new password *" name="forgot_password_confirmation" type="password" autocomplete="new-password" required />
                    <div class="sm:col-span-2 flex justify-end pt-1">
                        <x-ui.button type="submit" busy>Verify code &amp; reset password</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-ui.card>
