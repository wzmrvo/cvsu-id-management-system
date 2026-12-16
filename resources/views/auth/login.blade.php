<x-layouts.auth title="Sign in">
    <h1 class="text-2xl font-semibold tracking-tight">Welcome back, Kabsuhenyo!</h1>
    <p class="mt-1 text-sm text-gray-500">Sign in to manage your student ID application.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    @if (session('status'))
        <div class="mt-4 rounded-lg border border-cvsu-green/20 bg-cvsu-green-50 px-3.5 py-2.5 text-xs font-medium text-cvsu-green-dark">
            {{ session('status') }}
        </div>
    @endif

    <form class="mt-6 space-y-4" method="POST" action="{{ route('login.store') }}">
        @csrf
        <x-ui.field label="CvSU email address" name="email" type="email" autocomplete="email" value="{{ old('email') }}" placeholder="name@cvsu.edu.ph" required />
        <x-ui.field label="Password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required />
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2 text-gray-600">
                <input type="checkbox" name="remember" value="1" class="rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green">
                Keep me signed in
            </label>
            <a href="{{ route('password.request') }}" class="font-medium text-cvsu-green hover:underline">Forgot password?</a>
        </div>
        <x-ui.button type="submit" class="w-full" busy>Sign in</x-ui.button>
    </form>

    <x-auth.google-button />

    <p class="mt-6 text-center text-sm text-gray-600">New to the portal? <a href="{{ route('register') }}" class="font-semibold text-cvsu-green hover:underline">Create account</a></p>
</x-layouts.auth>
