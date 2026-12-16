@props([
    'studentNumber' => '202406340',
    'fullName' => 'LORAINE R. PELIÑA',
    'program' => 'BACHELOR OF SCIENCE IN INFORMATION TECHNOLOGY',
    'photoSrc' => null,
    'signatureSrc' => null,
    'guardianName' => 'DANA PELIÑA',
    'guardianContact' => '0908-253-4626',
    'address' => 'GREENVILLE HOMES SUBDIVISION, SAHUD-ULAN, TANZA, CAVITE',
    'sex' => 'FEMALE',
    'bloodType' => 'O',
    'reactive' => false,
])
@php
    $dbSignatory = \App\Models\Setting::getValue('registrar_signatory', [
        'name' => 'EDWINA O. RODEROS, RPm',
        'title' => 'University Registrar',
        'signature_path' => null,
        'signature_data_uri' => null,
    ]);

    $signatorySigSrc = ! empty($dbSignatory['signature_data_uri'])
        ? (string) $dbSignatory['signature_data_uri']
        : null;

    if ($signatorySigSrc === null && ! empty($dbSignatory['signature_path']) && \Illuminate\Support\Facades\Storage::disk('local')->exists((string) $dbSignatory['signature_path'])) {
        $rawSignatoryBytes = \Illuminate\Support\Facades\Storage::disk('local')->get((string) $dbSignatory['signature_path']);
        if ($rawSignatoryBytes !== null && $rawSignatoryBytes !== '') {
            $ext = strtolower(pathinfo((string) $dbSignatory['signature_path'], PATHINFO_EXTENSION) ?: 'png');
            $mime = in_array($ext, ['jpg', 'jpeg'], true) ? 'image/jpeg' : 'image/png';
            $signatorySigSrc = 'data:'.$mime.';base64,'.base64_encode($rawSignatoryBytes);
        }
    }

    $termYear = (string) (\App\Models\Setting::getValue('academic.current_year', ['value' => '2026-2027'])['value'] ?? '2026-2027');
    $termSemRaw = (string) (\App\Models\Setting::getValue('academic.current_semester', ['value' => '1st'])['value'] ?? '1st');
    $termSemLabel = match (strtolower(trim($termSemRaw))) {
        '1', '1st', 'first', 'first semester', '1st semester' => 'FIRST SEMESTER',
        '2', '2nd', 'second', 'second semester', '2nd semester' => 'SECOND SEMESTER',
        'midyear', 'summer' => 'MIDYEAR',
        default => strtoupper(trim($termSemRaw)),
    };
    $ayDisplay = 'AY '.str_replace('-', ' - ', $termYear);
@endphp
<div x-data="{
        side: 'front',
        sigName: @js($dbSignatory['name'] ?? 'EDWINA O. RODEROS, RPm'),
        sigTitle: @js($dbSignatory['title'] ?? 'University Registrar'),
        sigImg: @js($signatorySigSrc)
    }" class="space-y-3">
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Physical ID Preview</span>
        <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5 text-xs">
            <button type="button" x-on:click="side = 'front'"
                :class="side === 'front' ? 'bg-white text-cvsu-green shadow-xs font-semibold' : 'text-gray-600'"
                class="rounded-md px-2.5 py-1 transition">Front</button>
            <button type="button" x-on:click="side = 'back'"
                :class="side === 'back' ? 'bg-white text-cvsu-green shadow-xs font-semibold' : 'text-gray-600'"
                class="rounded-md px-2.5 py-1 transition">Back</button>
            <button type="button" x-on:click="side = 'both'"
                :class="side === 'both' ? 'bg-white text-cvsu-green shadow-xs font-semibold' : 'text-gray-600'"
                class="rounded-md px-2.5 py-1 transition">Both</button>
        </div>
    </div>

    <div class="flex flex-wrap justify-center gap-4">
        {{-- FRONT OF PHYSICAL CVSU ID --}}
        <div x-show="side === 'front' || side === 'both'"
             class="relative flex h-[400px] w-[252px] shrink-0 flex-col overflow-hidden rounded-xl border border-gray-300 bg-white shadow-md select-none">
            {{-- Header --}}
            <div class="flex h-14 items-stretch">
                <div class="flex w-14 shrink-0 items-center justify-center bg-[#D69E2E] p-1.5">
                    <x-ui.logo class="h-10 w-10 rounded-full bg-white/90 p-0.5" />
                </div>
                <div class="flex flex-1 flex-col justify-center bg-[#154D32] px-2.5 text-white">
                    <p class="text-[7px] leading-tight text-white/90">Republic of the Philippines</p>
                    <p class="text-[10px] font-bold leading-tight tracking-tight">CAVITE STATE UNIVERSITY</p>
                    <p class="text-[8px] leading-tight text-[#F6D57E]">Indang, Cavite</p>
                </div>
            </div>

            {{-- Decorative angled accents --}}
            <div class="pointer-events-none absolute right-0 top-14 h-7 w-20 bg-gradient-to-l from-[#D69E2E]/80 via-[#1E6B45]/70 to-transparent" style="clip-path: polygon(0 0, 100% 0, 100% 100%, 28% 100%);"></div>

            {{-- Photo & Signature area --}}
            <div class="relative flex flex-1 flex-col items-center justify-center px-4 pt-3">
                <div class="h-28 w-28 overflow-hidden border-2 border-[#D97724] bg-gray-100 shadow-xs">
                    @if($reactive)
                        <template x-if="{{ $photoSrc }}">
                            <img :src="{{ $photoSrc }}" alt="Student ID photo" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!({{ $photoSrc }})">
                            <div class="flex h-full w-full items-center justify-center text-[10px] text-gray-400">1x1 Photo</div>
                        </template>
                    @else
                        @if($photoSrc)
                            <img src="{{ $photoSrc }}" alt="Student ID photo" class="h-full w-full object-cover">
                        @else
                            <x-ui.photo class="h-full w-full border-0" />
                        @endif
                    @endif
                </div>

                {{-- Student Signature --}}
                <div class="mt-2 flex h-11 w-36 items-center justify-center">
                    @if($reactive)
                        <template x-if="{{ $signatureSrc }}">
                            <img :src="{{ $signatureSrc }}" alt="Student signature" class="max-h-10 max-w-full object-contain">
                        </template>
                        <template x-if="!({{ $signatureSrc }})">
                            <span class="text-[9px] italic text-gray-400">Signature</span>
                        </template>
                    @else
                        <img src="{{ $signatureSrc ?: asset('images/sample-signature.svg') }}" alt="Student signature" class="max-h-10 max-w-full object-contain">
                    @endif
                </div>
            </div>

            {{-- Bottom Info Bands --}}
            <div class="mt-auto text-center">
                <div class="bg-[#113D28] px-2 py-1.5 text-[11px] font-bold uppercase tracking-wide text-white">
                    @if($reactive)
                        <span x-text="({{ $fullName }}) || 'STUDENT NAME'"></span>
                    @else
                        {{ $fullName }}
                    @endif
                </div>
                <div class="bg-[#DED8C8] px-2 py-1 text-[8.5px] font-bold uppercase leading-tight text-[#1E293B]">
                    @if($reactive)
                        <span x-text="({{ $program }}) || 'DEGREE PROGRAM'"></span>
                    @else
                        {{ $program }}
                    @endif
                </div>
                <div class="relative bg-[#5C7A4B] px-2 pb-4 pt-1.5">
                    <span class="inline-block rounded-full bg-[#C94D32] px-4 py-0.5 font-mono text-[10px] font-bold tracking-wider text-white shadow-xs">
                        @if($reactive)
                            <span x-text="({{ $studentNumber }}) || '000000000'"></span>
                        @else
                            {{ $studentNumber }}
                        @endif
                    </span>
                    <div class="absolute bottom-0 right-0 bg-[#D99B38] px-2.5 py-0.5 text-[7px] font-bold tracking-wider text-white">
                        TRUTH · EXCELLENCE · SERVICE
                    </div>
                </div>
            </div>
        </div>

        {{-- BACK OF PHYSICAL CVSU ID (Matches clear physical ID photo) --}}
        <div x-show="side === 'back' || side === 'both'" x-cloak
             class="relative flex h-[400px] w-[252px] shrink-0 flex-col justify-between overflow-hidden rounded-xl border border-gray-300 bg-white px-3.5 py-3.5 text-[#0F172A] shadow-md select-none">
            <div>
                <div class="text-center">
                    <p class="text-[13px] font-bold tracking-wide underline underline-offset-2">IMPORTANT</p>
                    <p class="mt-2 text-[8px] font-medium uppercase leading-snug tracking-tight">
                        REPORT LOSS OF THIS CARD IMMEDIATELY TO<br>THE OFFICE OF THE UNIVERSITY REGISTRAR
                    </p>
                </div>

                <div class="-mx-3.5 mt-2.5 bg-black py-1 text-center text-[8px] font-bold uppercase tracking-wide text-white">
                    IN CASE OF EMERGENCY PLEASE CONTACT:
                </div>

                {{-- Guardian & Emergency Box --}}
                <div class="mt-2.5 border border-black/80 px-2.5 py-2 text-[8px] leading-snug">
                    <div class="flex items-baseline gap-1">
                        <span class="shrink-0 text-gray-800">Name of Guardian:</span>
                        <span class="flex-1 border-b border-gray-600 pb-0.5 font-semibold uppercase">
                            @if($reactive)
                                <span x-text="({{ $guardianName }}) || ''"></span>
                            @else
                                {{ $guardianName }}
                            @endif
                        </span>
                    </div>
                    <div class="mt-2 flex items-baseline gap-1">
                        <span class="shrink-0 text-gray-800">Contact No.:</span>
                        <span class="flex-1 border-b border-gray-600 pb-0.5 font-semibold">
                            @if($reactive)
                                <span x-text="({{ $guardianContact }}) || ''"></span>
                            @else
                                {{ $guardianContact }}
                            @endif
                        </span>
                    </div>
                    <div class="mt-2">
                        <p class="text-gray-800">Address:</p>
                        <p class="mt-0.5 min-h-[46px] text-[8px] font-semibold uppercase leading-[15px] underline decoration-gray-500 underline-offset-[3px]">
                            @if($reactive)
                                <span x-text="({{ $address }}) || ''"></span>
                            @else
                                {{ $address }}
                            @endif
                        </p>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2 text-[8px]">
                        <div class="flex flex-1 items-baseline gap-1">
                            <span class="shrink-0 text-gray-800">Sex:</span>
                            <span class="flex-1 border-b border-gray-600 pb-0.5 font-semibold uppercase">
                                @if($reactive)
                                    <span x-text="({{ $sex }}) || ''"></span>
                                @else
                                    {{ $sex }}
                                @endif
                            </span>
                        </div>
                        <div class="flex w-24 items-baseline gap-1">
                            <span class="shrink-0 text-gray-800">Blood Type:</span>
                            <span class="flex-1 border-b border-gray-600 pb-0.5 text-center font-semibold uppercase">
                                @if($reactive)
                                    <span x-text="({{ $bloodType }}) || ''"></span>
                                @else
                                    {{ $bloodType }}
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Configurable University Registrar Signatory --}}
            <div class="mt-1 flex flex-col items-center text-center">
                <img :src="sigImg || '{{ asset('images/sample-signature.svg') }}'" alt="University Registrar signature" class="-mb-1.5 h-8 object-contain">
                <p class="text-[8.5px] font-extrabold uppercase leading-tight tracking-tight" x-text="sigName"></p>
                <p class="text-[7.5px] text-gray-800" x-text="sigTitle"></p>
            </div>

            {{-- Bottom Validation Footer (Matches clear physical ID photo) --}}
            <div class="flex items-end justify-between border-t border-gray-200 pt-1.5 text-[7px] leading-tight">
                <div class="font-bold uppercase">
                    <p>{{ $termSemLabel }}</p>
                    <p>{{ $ayDisplay }}</p>
                </div>
                <div class="text-right text-gray-600">
                    <p class="uppercase">VALIDATION PERIOD</p>
                    <p>(Library Sticker)</p>
                </div>
            </div>
        </div>
    </div>
</div>
