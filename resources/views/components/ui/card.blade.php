@props(['title' => null, 'eyebrow' => null, 'flush' => false])
<section {{ $attributes->class(['cvsu-card-hover rounded-xl border border-gray-200 bg-white shadow-xs']) }}>
    @if($title || $eyebrow || isset($actions))
        <div class="flex flex-col gap-2.5 border-b border-gray-100 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div class="min-w-0">
                @if($eyebrow)<p class="text-[11px] font-semibold uppercase tracking-wider text-cvsu-green">{{ $eyebrow }}</p>@endif
                @if($title)<h2 class="text-sm font-semibold">{{ $title }}</h2>@endif
            </div>
            @isset($actions)<div class="flex flex-wrap items-center gap-2 sm:shrink-0">{{ $actions }}</div>@endisset
        </div>
    @endif
    <div @class(['p-4 sm:p-5' => ! $flush])>{{ $slot }}</div>
</section>
