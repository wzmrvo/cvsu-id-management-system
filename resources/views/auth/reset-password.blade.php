<x-layouts.auth title="Set new password">
    <h1 class="text-2xl font-semibold tracking-tight">Choose a new password</h1>
    <p class="mt-1 text-sm text-gray-500">Enter your email and a new password for your CvSU ID Portal account.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-ui.field label="Email address" name="email" type="email" autocomplete="email" :value="old('email', $email)" required />
        <x-ui.field label="New password" name="password" type="password" autocomplete="new-password" required />
        <x-ui.field label="Confirm new password" name="password_confirmation" type="password" autocomplete="new-password" required />
        <x-ui.button type="submit" class="w-full" busy>Reset password</x-ui.button>
    </form>
    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-cvsu-green hover:underline">← Back to sign in</a></p>
</x-layouts.auth>
