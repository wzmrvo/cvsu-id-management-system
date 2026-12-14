@props(['title' => 'Legal & Privacy'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Cavite State University ID Portal</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 text-cvsu-ink antialiased flex flex-col">
    <header class="border-b border-gray-200 bg-white">
        <div class="mx-auto flex max-w-4xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <x-ui.logo class="h-10 w-10" />
                <div>
                    <p class="text-sm font-bold text-cvsu-green-dark">Cavite State University</p>
                    <p class="text-xs text-gray-500">Student ID Application &amp; Verification Portal</p>
                </div>
            </a>
            <div class="flex items-center gap-2 text-xs font-semibold">
                @auth
                    @php
                        $portalUrl = match (auth()->user()->role->value) {
                            'admin' => route('admin.dashboard'),
                            'registrar' => route('registrar.overview'),
                            default => route('student.dashboard'),
                        };
                    @endphp
                    <a href="{{ $portalUrl }}" class="rounded-lg bg-cvsu-green px-3 py-1.5 text-white hover:bg-cvsu-green-dark">Back to Portal</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg border border-gray-300 px-3 py-1.5 text-gray-700 hover:bg-gray-50">Sign in</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-4xl flex-1 px-4 py-8 sm:px-6">
        {{ $slot }}
    </main>

    <footer class="border-t border-gray-200 bg-white py-5 text-center">
        <div class="mx-auto max-w-4xl space-y-2 px-4 sm:px-6">
            <x-legal.footer-links />
            <p class="text-[11px] text-gray-400">© {{ date('Y') }} Cavite State University · Student ID Application &amp; Verification System</p>
        </div>
    </footer>

    <x-legal.cookie-notice />
</body>
</html>
