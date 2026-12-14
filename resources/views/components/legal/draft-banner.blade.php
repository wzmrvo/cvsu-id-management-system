@php
    $isReviewed = (bool) (\App\Models\Setting::getValue('legal.reviewed', ['value' => false])['value'] ?? false);
@endphp

@if (! $isReviewed)
    <div role="status" class="border-b border-amber-300 bg-amber-50 px-4 py-2 text-center text-xs font-semibold text-amber-950">
        DRAFT: pending review by the university's Data Protection Officer and counsel.
    </div>
@endif
