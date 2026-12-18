@props(['dark' => false, 'relative' => false])
@php
    $linkClass = 'hover:underline ' . ($dark ? 'hover:text-white' : 'hover:text-cvsu-green');
    $privacyUrl = $relative
        ? (\Illuminate\Support\Facades\Route::has('legal.privacy') ? route('legal.privacy', [], false) : '/privacy')
        : route('legal.privacy');
    $termsUrl = $relative
        ? (\Illuminate\Support\Facades\Route::has('legal.terms') ? route('legal.terms', [], false) : '/terms')
        : route('legal.terms');
    $cookiesUrl = $relative
        ? (\Illuminate\Support\Facades\Route::has('legal.cookies') ? route('legal.cookies', [], false) : '/cookies')
        : route('legal.cookies');
    $rightsUrl = $relative
        ? (\Illuminate\Support\Facades\Route::has('legal.rights') ? route('legal.rights', [], false) : '/privacy/rights')
        : route('legal.rights');
@endphp

<nav aria-label="Legal and privacy links" class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs {{ $dark ? 'text-white/80' : 'text-gray-500' }}">
    <a href="{{ $privacyUrl }}" class="{{ $linkClass }}">Privacy Policy</a>
    <a href="{{ $termsUrl }}" class="{{ $linkClass }}">Terms &amp; Conditions</a>
    <a href="{{ $cookiesUrl }}" class="{{ $linkClass }}">Cookie Policy</a>
    <a href="{{ $rightsUrl }}" class="{{ $linkClass }}">Your Data Rights</a>
</nav>
