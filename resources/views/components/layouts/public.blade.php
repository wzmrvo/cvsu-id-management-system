@props(['title' => 'Legal & Privacy', 'errorMode' => false])
@php
    $csrfToken = '';
    try {
        $csrfToken = csrf_token() ?? '';
    } catch (\Throwable) {
        $csrfToken = '';
    }

    $isAuthed = false;
    $portalUrl = '/sign-in';
    $loginUrl = '/sign-in';
    try {
        if (\Illuminate\Support\Facades\Route::has('login')) {
            $loginUrl = $errorMode ? route('login', [], false) : route('login');
        }
        $isAuthed = auth()->hasUser();
        if ($isAuthed) {
            $roleValue = auth()->user()?->role?->value ?? null;
            $portalUrl = match ($roleValue) {
                'admin' => $errorMode ? route('admin.dashboard', [], false) : route('admin.dashboard'),
                'registrar' => $errorMode ? route('registrar.overview', [], false) : route('registrar.overview'),
                default => $errorMode ? route('student.dashboard', [], false) : route('student.dashboard'),
            };
        }
    } catch (\Throwable) {
        $isAuthed = false;
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if($csrfToken !== '')
        <meta name="csrf-token" content="{{ $csrfToken }}">
    @endif
    <title>{{ $title }} · Cavite State University ID Portal</title>
    <link rel="icon" href="{{ asset('images/cvsu-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="{{ $errorMode ? 'min-h-screen min-h-dvh overflow-x-hidden bg-cvsu-bg font-sans text-cvsu-ink antialiased flex flex-col' : 'min-h-screen bg-gray-50 text-cvsu-ink antialiased flex flex-col' }}">
    <header class="{{ $errorMode ? 'border-b-2 border-cvsu-gold/70 bg-white' : 'border-b border-gray-200 bg-white' }}">
        <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-4 py-3.5 sm:gap-4 sm:px-6 sm:py-4">
            <a href="{{ $errorMode ? '/' : url('/') }}" class="flex min-w-0 items-center gap-3">
                <x-ui.logo class="h-9 w-9 sm:h-10 sm:w-10" />
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-cvsu-green-dark">Cavite State University</p>
                    <p class="truncate text-xs text-gray-500">Student ID Application &amp; Verification Portal</p>
                </div>
            </a>
            <div class="flex shrink-0 items-center gap-2 text-xs font-semibold">
                @if($isAuthed)
                    <a href="{{ $portalUrl }}" class="inline-flex min-h-[40px] items-center rounded-lg bg-cvsu-green px-3 py-1.5 text-white hover:bg-cvsu-green-dark">Back to Portal</a>
                @else
                    <a href="{{ $loginUrl }}" class="inline-flex min-h-[40px] items-center rounded-lg border border-gray-300 px-3 py-1.5 text-gray-700 hover:bg-gray-50">Sign in</a>
                @endif
            </div>
        </div>
    </header>

    <main @class([
        'mx-auto w-full max-w-4xl flex-1 px-4 sm:px-6',
        'flex items-center justify-center py-8 sm:py-12' => $errorMode,
        'py-8' => ! $errorMode,
    ])>
        {{ $slot }}
    </main>

    <footer class="border-t border-gray-200 bg-white py-5 text-center">
        <div class="mx-auto max-w-4xl space-y-2 px-4 sm:px-6">
            <x-legal.footer-links :relative="$errorMode" />
            <p class="text-[11px] text-gray-400">© {{ date('Y') }} Cavite State University · Student ID Application &amp; Verification System</p>
        </div>
    </footer>

    @if(! $errorMode)
        <x-legal.cookie-notice />
    @endif
</body>
</html>
