@props([
    'purpose',
    'required' => true,
    'name' => null,
    'text' => null,
])

@php
    $purposeEnum = $purpose instanceof \App\Enums\ConsentPurpose ? $purpose : \App\Enums\ConsentPurpose::from($purpose);
    $fieldName = $name ?? 'consents['.$purposeEnum->value.']';
    $docType = $purposeEnum->documentType();
    $doc = \App\Models\LegalDocument::currentFor($docType);
    $errorKey = str_replace(['[', ']'], ['.', ''], $fieldName);
@endphp

<div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 text-sm">
    <input type="hidden" name="consent_documents[{{ $purposeEnum->value }}]" value="{{ $doc?->id }}">
    <label class="flex items-start gap-2.5 cursor-pointer">
        <input
            type="checkbox"
            name="{{ $fieldName }}"
            value="1"
            @checked(old($errorKey))
            @if ($required) required @endif
            class="mt-0.5 h-4 w-4 rounded border-gray-300 text-cvsu-green focus:ring-2 focus:ring-cvsu-green/30"
        >
        <span class="flex-1 text-xs leading-relaxed text-gray-800">
            {{ $text ?? $purposeEnum->checkboxText() }}
            @if ($required)
                <span class="font-semibold text-red-600" aria-hidden="true">*</span>
            @endif
            <a href="{{ route($docType->routeName()) }}" target="_blank" rel="noopener noreferrer" class="ml-1 font-semibold text-cvsu-green hover:underline">
                Read {{ $docType->label() }} ↗
            </a>
            <span class="mt-1 block text-[11px] text-gray-500" title="{{ $purposeEnum->tooltipText() }}">
                {{ $purposeEnum->tooltipText() }}
            </span>
        </span>
    </label>
    @error($errorKey)
        <p role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
    @enderror
</div>
