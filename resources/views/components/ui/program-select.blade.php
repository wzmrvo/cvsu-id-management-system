@props([
    'label' => null,
    'name' => 'program',
    'id' => null,
    'value' => null,
    'placeholder' => 'Select CvSU degree program',
    'hint' => null,
    'required' => false,
    'errorWhen' => null,
    'errorText' => null,
])
@php
    $fieldId = $id ?? ($name . '_' . substr(md5(uniqid((string) mt_rand(), true)), 0, 6));
    $grouped = \App\Support\CvsuPrograms::grouped();
    $allPrograms = \App\Support\CvsuPrograms::all();
    $selectedValue = (string) ($value ?? '');
    $xModel = $attributes->get('x-model');
    $hasCustomServerValue = $selectedValue !== '' && ! in_array($selectedValue, $allPrograms, true);
@endphp

<div>
    @if ($label)
        <label for="{{ $fieldId }}" class="mb-1.5 block text-sm font-medium text-gray-700">{{ $label }}</label>
    @endif

    <select
        id="{{ $fieldId }}"
        name="{{ $name }}"
        @required($required)
        {{ $attributes->class([
            'min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base text-cvsu-ink focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25 sm:text-sm',
        ]) }}
    >
        <option value="">{{ $placeholder }}</option>

        @if ($hasCustomServerValue)
            <option value="{{ $selectedValue }}" selected>{{ $selectedValue }}</option>
        @endif

        @if ($xModel)
            <template x-if="({{ $xModel }}) && !@js($allPrograms).includes({{ $xModel }})">
                <option :value="{{ $xModel }}" x-text="{{ $xModel }}"></option>
            </template>
        @endif

        @foreach ($grouped as $college => $programs)
            <optgroup label="{{ $college }}">
                @foreach ($programs as $programOption)
                    <option value="{{ $programOption }}" @selected(! $xModel && $selectedValue === $programOption)>
                        {{ $programOption }}
                    </option>
                @endforeach
            </optgroup>
        @endforeach
    </select>

    @if ($hint)
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif

    @if ($errorWhen && $errorText)
        <p x-show="{{ $errorWhen }}" x-cloak class="mt-1 text-xs text-red-600">{{ $errorText }}</p>
    @endif
</div>
