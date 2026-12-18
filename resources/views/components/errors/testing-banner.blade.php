@props([
    'label' => null,
    'message' => null,
])
@php
    $resolvedLabel = $label ?? (string) config('app.testing_phase_label', 'TESTING ENVIRONMENT');
    $resolvedMessage = $message ?? (string) config('app.testing_phase_message', 'This system is currently undergoing testing and evaluation. Some features may be temporarily unavailable.');
@endphp

<div role="note" class="flex flex-col gap-1.5 sm:flex-row sm:items-start sm:gap-2.5">
    <span class="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full bg-cvsu-gold-50 px-2.5 py-0.5 text-[11px] font-semibold tracking-wide text-cvsu-ink ring-1 ring-inset ring-cvsu-gold/40">
        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-cvsu-gold" aria-hidden="true"></span>
        <span>{{ $resolvedLabel }}</span>
    </span>
    <p class="text-xs leading-relaxed text-cvsu-muted">{{ $resolvedMessage }}</p>
</div>
