@props(['title' => 'Why we ask for this'])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-cvsu-green/20 bg-cvsu-green-50/60 px-3 py-2 text-xs text-gray-700']) }}>
    <span class="font-semibold text-cvsu-green-dark">{{ $title }}:</span>
    <span>{{ $slot }}</span>
</div>
