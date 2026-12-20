{{-- errorWhen: optional Alpine expression (e.g. "tried && !f.contact") that shows errorText --}}
@props(['label', 'name', 'type' => 'text', 'hint' => null, 'errorWhen' => null, 'errorText' => 'This field is required.'])
<div>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-gray-700">{{ $label }}</label>
    @if ($type === 'password')
        <div class="relative">
            <input id="{{ $name }}" name="{{ $name }}" type="password"
                {{ $attributes->class([
                    'block min-h-[44px] w-full rounded-lg border bg-white px-3 py-2 pr-11 text-base placeholder:text-gray-400 focus:outline-none focus:ring-2 sm:text-sm',
                    'border-gray-300 focus:border-cvsu-green focus:ring-cvsu-green/25' => ! $errors->has($name),
                    'border-red-500 focus:ring-red-200' => $errors->has($name),
                ]) }}>
            <button type="button"
                    onclick="var i=this.parentElement.querySelector('input');var show=i.type==='password';i.type=show?'text':'password';this.setAttribute('aria-label',show?'Hide password':'Show password');this.setAttribute('aria-pressed',show?'true':'false');this.querySelector('[data-eye-show]').classList.toggle('hidden',show);this.querySelector('[data-eye-hide]').classList.toggle('hidden',!show);"
                    aria-label="Show password"
                    aria-pressed="false"
                    class="absolute inset-y-0 right-0 flex min-w-[44px] items-center justify-center px-3 text-gray-400 hover:text-gray-600 focus:outline-none">
                <svg data-eye-show class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-7.5 9.75-7.5 9.75 7.5 9.75 7.5-3.75 7.5-9.75 7.5S2.25 12 2.25 12Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" />
                </svg>
                <svg data-eye-hide class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.584 10.587a2.999 2.999 0 0 0 4.242 4.243M9.878 5.08A9.77 9.77 0 0 1 12 4.5c6 0 9.75 7.5 9.75 7.5a17.28 17.28 0 0 1-3.112 4.303M6.61 6.61C4.07 8.43 2.25 12 2.25 12s3.75 7.5 9.75 7.5a9.7 9.7 0 0 0 4.19-.94" />
                </svg>
            </button>
        </div>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
            {{ $attributes->class([
                'block min-h-[44px] w-full rounded-lg border bg-white px-3 py-2 text-base placeholder:text-gray-400 focus:outline-none focus:ring-2 sm:text-sm',
                'border-gray-300 focus:border-cvsu-green focus:ring-cvsu-green/25' => ! $errors->has($name),
                'border-red-500 focus:ring-red-200' => $errors->has($name),
            ]) }}>
    @endif
    @if($hint)<p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>@endif
    @if($errorWhen)<p x-show="{{ $errorWhen }}" x-cloak class="mt-1 text-xs text-red-600">{{ $errorText }}</p>@endif
    @error($name)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
</div>
