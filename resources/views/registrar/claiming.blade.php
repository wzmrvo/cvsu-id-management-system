<x-layouts.portal role="registrar" active="claiming" title="Claiming day">
    <x-ui.page-header title="Claiming day" subtitle="Look up a student by claiming reference number, verify their photo, and print their ID." :crumbs="[['Registrar workspace', route('registrar.overview')], ['Claiming day', null]]">
        <x-slot:actions>
            <x-ui.button variant="outline" size="sm" href="{{ route('registrar.claiming-calendar') }}">
                <x-ui.icon name="calendar" class="h-4 w-4" /> Manage claiming calendar
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.card class="mb-6">
        <form method="GET" action="{{ route('registrar.claiming') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-0 flex-1">
                <x-ui.field label="Claiming reference number" name="ref" value="{{ request('ref') }}" placeholder="CVSU-261213-001" autofocus />
            </div>
            <x-ui.button type="submit" busy><x-ui.icon name="search" /> Find student</x-ui.button>
        </form>
    </x-ui.card>

    @if ($lookup)
        <x-ui.card title="Lookup result" class="mb-6">
            <x-ui.alert :variant="$lookup['valid'] ? 'info' : 'danger'" class="mb-4">{{ $lookup['message'] }}</x-ui.alert>
            @if ($lookup['schedule'])
                @php
                    $sched = $lookup['schedule'];
                    $app = $sched->application;
                    $claim = $app->claim;
                    $latestJob = $app->printJobs()->latest('id')->first();
                    $activeDocs = $app->documents->where('state', \App\Enums\DocumentState::Active);
                    $appPhotoDoc = $claim?->faceDocument
                        ?? $activeDocs->firstWhere('type', \App\Enums\DocumentType::PhotoEnhanced)
                        ?? $activeDocs->firstWhere('type', \App\Enums\DocumentType::PhotoSubmitted);
                    $appSigDoc = $claim?->signatureDocument
                        ?? $activeDocs->firstWhere('type', \App\Enums\DocumentType::Signature);
                    $photoFileExists = $appPhotoDoc && $appPhotoDoc->disk && $appPhotoDoc->path && \Illuminate\Support\Facades\Storage::disk($appPhotoDoc->disk)->exists($appPhotoDoc->path);
                    $sigFileExists = $appSigDoc && $appSigDoc->disk && $appSigDoc->path && \Illuminate\Support\Facades\Storage::disk($appSigDoc->disk)->exists($appSigDoc->path);
                    $readyToPrint = $claim && $claim->info_check_passed && ($claim->signature_document_id || $appSigDoc);
                @endphp
                <dl class="grid gap-3 text-sm sm:grid-cols-3">
                    <div><dt class="text-xs text-gray-500">Student</dt><dd class="font-semibold">{{ $app->first_name }} {{ $app->last_name }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Student Number</dt><dd class="font-mono">{{ $app->student_number }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Program</dt><dd>{{ $app->program }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Slot</dt><dd>{{ $sched->claimingSlot->slot_date }} · {{ $sched->claimingSlot->label }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Application Status</dt><dd class="font-medium">{{ ucfirst($app->status->value) }}</dd></div>
                </dl>

                @if ($lookup['valid'])
                    <div class="mt-6 space-y-5 border-t border-gray-100 pt-6">
                        {{-- Step 1: Simple Identity & Photo Check (retrieves application photo & signature automatically) --}}
                        <div class="rounded-xl border border-gray-200 p-4" x-data="{ mode: '{{ $claim && $claim->info_check_passed ? 'done' : 'photo_valid' }}', replaceOpen: false, photoOk: false }">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-semibold uppercase tracking-wider text-cvsu-green">1. Identity &amp; Photo Check</p>
                                @if ($claim && $claim->info_check_passed)
                                    <span class="inline-flex items-center rounded-full bg-cvsu-green-50 px-2.5 py-0.5 text-xs font-semibold text-cvsu-green-dark">
                                        Verified ({{ $claim->second_verification === \App\Enums\SecondVerificationStatus::PhotoInvalid ? 'Photo replaced' : 'Matches application' }})
                                    </span>
                                @endif
                            </div>

                            {{-- Retrieved Photo & Signature from Application --}}
                            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
                                    <p class="mb-2 text-xs font-semibold text-gray-700">
                                        {{ $claim?->faceDocument ? 'Face-to-Face Replacement Photo' : 'Submitted 1×1 Photo' }}
                                    </p>
                                    @if ($photoFileExists)
                                        <div class="mx-auto aspect-square w-36 overflow-hidden rounded-lg border border-gray-200 bg-white">
                                            <img src="{{ route('registrar.documents.show', $appPhotoDoc) }}" alt="Student ID photo" class="h-full w-full object-cover">
                                        </div>
                                    @else
                                        <p class="rounded-lg border border-amber-200 bg-amber-50 p-2.5 text-xs text-amber-800">
                                            Photo file is missing from server storage (likely cleared by a server redeploy). Use <strong>Replace photo</strong> below to upload a new 1×1 photo.
                                        </p>
                                    @endif
                                </div>
                                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
                                    <p class="mb-2 text-xs font-semibold text-gray-700">Retrieved Application E-Signature</p>
                                    @if ($sigFileExists)
                                        <div class="mx-auto flex h-36 w-full max-w-xs items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-white p-2">
                                            <img src="{{ route('registrar.documents.show', $appSigDoc) }}" alt="Student signature" class="max-h-full max-w-full object-contain">
                                        </div>
                                    @else
                                        <p class="rounded-lg border border-amber-200 bg-amber-50 p-2.5 text-xs text-amber-800">
                                            Signature file is missing from server storage (likely cleared by a server redeploy).
                                        </p>
                                    @endif
                                </div>
                            </div>

                            @if ($claim && $claim->info_check_passed && ! $sigFileExists)
                                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50/50 p-4" x-data="{ sigData: '' }">
                                    <p class="mb-2 text-xs font-semibold text-amber-900">Signature file missing on server — capture replacement signature before printing:</p>
                                    <form method="POST" action="{{ route('registrar.claiming.signature', $sched) }}" enctype="multipart/form-data" class="space-y-3"
                                          x-on:signature-change="sigData = ($event.detail && $event.detail.src && $event.detail.src.startsWith('data:')) ? $event.detail.src : ''">
                                        @csrf
                                        <input type="hidden" name="signature_data" x-bind:value="sigData">
                                        <x-ui.signature-upload name="signature_file" :compact="true" />
                                        <x-ui.button type="submit" size="sm" busy>Save replacement signature</x-ui.button>
                                    </form>
                                </div>
                            @endif

                            @if ($claim && $claim->info_check_passed)
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-xs text-gray-600">Application photo and signature are ready for ID printing.</p>
                                    <button type="button" @click="replaceOpen = !replaceOpen" class="text-xs font-semibold text-cvsu-green hover:underline">
                                        <span x-text="replaceOpen ? 'Cancel photo replacement' : 'Face does not match? Replace photo'"></span>
                                    </button>
                                </div>

                                <div x-show="replaceOpen" x-cloak class="mt-4 border-t border-gray-100 pt-4">
                                    <form method="POST" action="{{ route('registrar.claiming.verify', $sched) }}" enctype="multipart/form-data" class="space-y-4" x-on:photo-change="photoOk = Boolean($event.detail && $event.detail.ok)">
                                        @csrf
                                        <input type="hidden" name="photo_status" value="photo_invalid">
                                        <input type="hidden" name="info_check_passed" value="1">
                                        <x-ui.photo-upload name="face_photo" />
                                        <div class="flex justify-end">
                                            <x-ui.button type="submit" size="sm" busy>Save replacement photo</x-ui.button>
                                        </div>
                                    </form>
                                </div>
                            @else
                                <form method="POST" action="{{ route('registrar.claiming.verify', $sched) }}" enctype="multipart/form-data" class="mt-4 space-y-4" x-on:photo-change="photoOk = Boolean($event.detail && $event.detail.ok)">
                                    @csrf
                                    <input type="hidden" name="info_check_passed" value="1">
                                    <input type="hidden" name="photo_status" x-bind:value="mode">

                                    <div class="grid gap-2 sm:grid-cols-2">
                                        <button type="button" @click="mode = 'photo_valid'"
                                            :class="mode === 'photo_valid' ? 'border-2 border-cvsu-green bg-cvsu-green-50 text-cvsu-green-dark' : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                                            class="rounded-xl p-3 text-left text-xs font-semibold transition">
                                            ✓ Photo matches student (use submitted photo &amp; signature)
                                        </button>
                                        <button type="button" @click="mode = 'photo_invalid'"
                                            :class="mode === 'photo_invalid' ? 'border-2 border-amber-600 bg-amber-50 text-amber-900' : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                                            class="rounded-xl p-3 text-left text-xs font-semibold transition">
                                            ↺ Face does not match — replace photo (1×1 + enhancer)
                                        </button>
                                    </div>

                                    <div x-show="mode === 'photo_invalid'" x-cloak class="rounded-xl border border-amber-200 bg-amber-50/40 p-4">
                                        <x-ui.photo-upload name="face_photo" />
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <x-ui.button type="submit" size="sm" busy>
                                            <span x-text="mode === 'photo_invalid' ? 'Replace photo &amp; proceed to print' : 'Confirm &amp; proceed to print'"></span>
                                        </x-ui.button>
                                    </div>
                                </form>
                            @endif
                        </div>

                        <div class="grid gap-4 lg:grid-cols-2">
                            {{-- Step 2: Print CR80 ID Card --}}
                            <div class="rounded-xl border border-gray-200 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wider text-cvsu-green">2. Print CR80 ID Card</p>
                                @if ($readyToPrint)
                                    @php
                                        $mi = $app->middle_name ? strtoupper(substr(trim((string) $app->middle_name), 0, 1)).'.' : '';
                                        $fullIdName = trim(implode(' ', array_filter([$app->first_name, $mi, $app->last_name])));
                                        $fullIdAddress = implode(', ', array_filter([$app->street_address, $app->barangay, $app->city_municipality, $app->province]));
                                    @endphp
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <form method="POST" action="{{ route('registrar.printing.create', $app) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            <input type="hidden" name="driver" value="browser">
                                            @if ($latestJob)
                                                <input type="text" name="reprint_reason" required placeholder="Reprint reason" class="min-h-[34px] rounded-lg border border-gray-300 px-2.5 py-1 text-xs">
                                            @endif
                                            <x-ui.button type="submit" size="sm" variant="outline" busy>{{ $latestJob ? 'Reprint CR80 PDF' : 'Generate CR80 Print PDF' }}</x-ui.button>
                                        </form>
                                        @if ($latestJob)
                                            <x-ui.button size="sm" href="{{ route('registrar.printing.pdf', $latestJob) }}" target="_blank">Open Print PDF</x-ui.button>
                                            @if ($latestJob->status->value !== 'printed')
                                                <form method="POST" action="{{ route('registrar.printing.printed', $latestJob) }}">
                                                    @csrf
                                                    <x-ui.button type="submit" size="sm" variant="gold" busy>Mark Printed OK</x-ui.button>
                                                </form>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-cvsu-green-50 px-2.5 py-1 text-xs font-semibold text-cvsu-green">Printed</span>
                                            @endif
                                        @endif
                                    </div>
                                    <div class="mt-4 border-t border-gray-100 pt-4">
                                        <x-ui.id-card-preview
                                            :student-number="$app->student_number"
                                            :full-name="$fullIdName"
                                            :program="$app->program"
                                            :photo-src="$photoFileExists ? route('registrar.documents.show', $appPhotoDoc) : null"
                                            :signature-src="$sigFileExists ? route('registrar.documents.show', $appSigDoc) : null"
                                            :guardian-name="$app->guardian_name"
                                            :guardian-contact="$app->guardian_contact"
                                            :address="$fullIdAddress"
                                            :sex="$app->sex"
                                            :blood-type="$app->blood_type"
                                        />
                                    </div>
                                @else
                                    <p class="mt-2 text-xs text-gray-500">Complete step 1 first.</p>
                                @endif
                            </div>

                            {{-- Step 3: Release & Mark Claimed --}}
                            <div class="rounded-xl border border-gray-200 p-4" x-data="{ confirmClaim: false }">
                                <p class="text-xs font-semibold uppercase tracking-wider text-cvsu-green">3. Release &amp; Mark Claimed</p>
                                @if ($latestJob && $latestJob->status->value === 'printed')
                                    <div class="mt-3">
                                        <x-ui.button type="button" size="sm" @click="confirmClaim = true">Mark as Claimed</x-ui.button>
                                    </div>
                                    <div x-show="confirmClaim" x-cloak @keydown.escape.window="confirmClaim = false" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4" role="dialog" aria-modal="true">
                                        <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl ring-1 ring-gray-200" @click.stop>
                                            <h3 class="text-sm font-bold text-gray-900">Confirm ID Release</h3>
                                            <p class="mt-1.5 text-xs text-gray-600">Mark {{ $app->first_name }} {{ $app->last_name }} ({{ $app->student_number }}) as Claimed? This completes the ID issuance.</p>
                                            <form method="POST" action="{{ route('registrar.claiming.mark-claimed', $app) }}" class="mt-4 flex justify-end gap-2">
                                                @csrf
                                                <x-ui.button type="button" size="sm" variant="outline" @click="confirmClaim = false">Cancel</x-ui.button>
                                                <x-ui.button type="submit" size="sm" busy>Confirm &amp; Mark Claimed</x-ui.button>
                                            </form>
                                        </div>
                                    </div>
                                @else
                                    <p class="mt-2 text-xs text-gray-500">Available after print job reaches Printed status.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            @endif
        </x-ui.card>
    @else
        <x-ui.card>
            <x-ui.empty-state icon="qr" title="Find a student by their claiming reference" text="Scanning or typing a reference only looks up the record and never changes status automatically." />
        </x-ui.card>
    @endif
</x-layouts.portal>
