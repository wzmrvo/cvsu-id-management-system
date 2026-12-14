@props(['dark' => false])

<nav aria-label="Legal and privacy links" class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs {{ $dark ? 'text-white/80' : 'text-gray-500' }}">
    <a href="{{ route('legal.privacy') }}" class="hover:underline {{ $dark ? 'hover:text-white' : 'hover:text-cvsu-green' }}">Privacy Policy</a>
    <a href="{{ route('legal.terms') }}" class="hover:underline {{ $dark ? 'hover:text-white' : 'hover:text-cvsu-green' }}">Terms &amp; Conditions</a>
    <a href="{{ route('legal.cookies') }}" class="hover:underline {{ $dark ? 'hover:text-white' : 'hover:text-cvsu-green' }}">Cookie Policy</a>
    <a href="{{ route('legal.rights') }}" class="hover:underline {{ $dark ? 'hover:text-white' : 'hover:text-cvsu-green' }}">Your Data Rights</a>
</nav>
