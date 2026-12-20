<x-layouts.portal role="registrar" active="verification" title="Review application">
    <x-ui.page-header title="Review application" subtitle="{{ $application ? $application->public_id . ' · Submitted ' . ($application->submitted_at?->format('M j, Y · g:i A') ?? '—') : 'Select an application from First verification' }}"
        :crumbs="[['Registrar workspace', route('registrar.overview')], ['First verification', route('registrar.verification')], ['Review', null]]">
        <x-slot:actions>
            <x-ui.button variant="outline" size="sm" href="{{ route('registrar.verification') }}">← Back to Verification</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    @if (! $application)
        <x-ui.card>
            <x-ui.empty-state icon="file" title="No application selected" text="Open an application from the First verification queue to review its photo, signature, and records.">
                <x-ui.button href="{{ route('registrar.verification') }}">Open verification queue</x-ui.button>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        @php
            $eligibility = app(\App\Services\EligibilityService::class)->check($application->student_number, $application);
            $photoDoc = $application->documents->where('state', \App\Enums\DocumentState::Active)->firstWhere('type', \App\Enums\DocumentType::PhotoEnhanced)
                ?? $application->documents->where('state', \App\Enums\DocumentState::Active)->firstWhere('type', \App\Enums\DocumentType::PhotoSubmitted);
            $sigDoc = $application->documents->where('state', \App\Enums\DocumentState::Active)->firstWhere('type', \App\Enums\DocumentType::Signature);
            $affidavitDoc = $application->documents->where('state', \App\Enums\DocumentState::Active)->firstWhere('type', \App\Enums\DocumentType::AffidavitOfLoss);
            $mi = $application->middle_name ? strtoupper(substr(trim($application->middle_name), 0, 1)) . '.' : '';
            $fullName = trim("{$application->first_name} {$mi} {$application->last_name}");
            $fullAddress = implode(', ', array_filter([$application->street_address, $application->barangay, $application->city_municipality, $application->province]));
        @endphp

        <x-ui.alert :variant="$eligibility['status'] === 'blocked' ? 'danger' : ($eligibility['status'] === 'warn' ? 'warning' : 'success')" class="mb-6">
            <p class="font-semibold">
                Eligibility: {{ strtoupper($eligibility['status']) }}
                · Academic status: {{ $eligibility['setting']?->academic_status?->label() ?? 'Enrolled' }}
                · Expected grad: {{ $eligibility['setting']?->expected_graduation_year ?? 'TBD' }}
            </p>
            <p class="mt-1 text-xs">
                Official records as of: {{ $eligibility['freshness']['lastImportAt'] ? $eligibility['freshness']['lastImportAt']->format('M j, Y · g:i A') : 'No completed import yet' }}.
            </p>
            @if ($eligibility['reasons'] !== [])
                <ul class="mt-1 list-disc pl-4 text-xs">
                    @foreach ($eligibility['reasons'] as $r)
                        <li>{{ $r }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($eligibility['setting']?->staff_notes)
                <p class="mt-2 rounded bg-white/70 px-2.5 py-1.5 text-xs"><strong>Staff notes:</strong> {{ $eligibility['setting']->staff_notes }}</p>
            @endif
        </x-ui.alert>

        <div x-data="{ c: { photo: false, signature: false, info: false }, editOpen: false, get all() { return this.c.photo && this.c.signature && this.c.info }, selectAll() { const t = !this.all; this.c.photo = t; this.c.signature = t; this.c.info = t; } }" class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                @if ($application->type->value === 'replacement')
                    <x-ui.card title="Lost ID Replacement · Affidavit of Loss">
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <div>
                                <p class="text-sm font-semibold text-amber-950">Cashier OR #: {{ $application->cashier_or_number ?? 'Not provided' }}</p>
                                <p class="text-xs text-amber-800">{{ $affidavitDoc?->original_name ?? 'No Affidavit uploaded' }}</p>
                            </div>
                            @if ($affidavitDoc)
                                <x-ui.button size="sm" variant="gold" href="{{ route('registrar.documents.show', $affidavitDoc) }}" target="_blank">View Affidavit</x-ui.button>
                            @endif
                        </div>
                    </x-ui.card>
                @endif

                <x-ui.card title="Submitted details vs Official Enrollment Record">
                    <x-slot:actions>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('registrar.messages.create', ['student' => $application->user?->public_id, 'application' => $application->public_id]) }}" class="text-xs font-semibold text-cvsu-green hover:underline">Message student</a>
                            <button type="button" x-on:click="editOpen = true" class="text-xs font-semibold text-cvsu-green hover:underline">Edit on the spot</button>
                        </div>
                    </x-slot:actions>
                    <x-ui.table :headers="['Field', 'Submitted by student', 'Enrollment record']">
                        <tr><td class="px-4 py-2.5 text-gray-500">Student number</td><td class="px-4 py-2.5 font-mono font-medium">{{ $application->student_number }}</td><td class="px-4 py-2.5 font-mono">{{ $application->enrollmentRecord?->student_number ?? 'Not linked' }}</td></tr>
                        <tr><td class="px-4 py-2.5 text-gray-500">Name on ID</td><td class="px-4 py-2.5 font-medium">{{ $fullName }}</td><td class="px-4 py-2.5">{{ $application->enrollmentRecord ? "{$application->enrollmentRecord->first_name} {$application->enrollmentRecord->middle_name} {$application->enrollmentRecord->last_name}" : '—' }}</td></tr>
                        <tr><td class="px-4 py-2.5 text-gray-500">Program</td><td class="px-4 py-2.5 font-medium">{{ $application->program }}</td><td class="px-4 py-2.5">{{ $application->enrollmentRecord?->program ?? '—' }}</td></tr>
                        <tr><td class="px-4 py-2.5 text-gray-500">Sex · Blood type</td><td class="px-4 py-2.5 font-medium">{{ $application->sex }} · {{ $application->blood_type }}</td><td class="px-4 py-2.5">{{ $application->enrollmentRecord?->sex ?? '—' }}</td></tr>
                        <tr><td class="px-4 py-2.5 text-gray-500">Home address</td><td class="px-4 py-2.5 font-medium">{{ $fullAddress }}</td><td class="px-4 py-2.5">PSGC Verified</td></tr>
                        <tr><td class="px-4 py-2.5 text-gray-500">Guardian</td><td class="px-4 py-2.5 font-medium">{{ $application->guardian_name }} ({{ $application->guardian_contact }})</td><td class="px-4 py-2.5">Emergency contact</td></tr>
                    </x-ui.table>
                </x-ui.card>

                <x-ui.card title="ID Card Layout Preview (Front & Back)">
                    <x-slot:actions>
                        <a href="{{ route('registrar.verification.preview-pdf', $application) }}" target="_blank" rel="noopener" class="inline-flex min-h-[36px] items-center rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">Preview PDF</a>
                    </x-slot:actions>
                    <x-ui.id-card-preview
                        :student-number="$application->student_number"
                        :full-name="$fullName"
                        :program="$application->program"
                        :photo-src="$photoDoc ? route('registrar.documents.show', $photoDoc) : null"
                        :signature-src="$sigDoc ? route('registrar.documents.show', $sigDoc) : null"
                        :guardian-name="$application->guardian_name"
                        :guardian-contact="$application->guardian_contact"
                        :address="$fullAddress"
                        :sex="$application->sex"
                        :blood-type="$application->blood_type"
                    />
                </x-ui.card>
            </div>

            <div class="space-y-6">
                <x-ui.card title="Submitted photo">
                    @if ($photoDoc && \Illuminate\Support\Facades\Storage::disk($photoDoc->disk)->exists($photoDoc->path))
                        <img src="{{ route('registrar.documents.show', $photoDoc) }}" alt="Student photo" class="mx-auto h-52 w-52 rounded-lg border border-gray-200 object-cover">
                        <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                            <a href="{{ route('registrar.documents.show', $photoDoc) }}" download class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">Download photo</a>
                            <form method="POST" action="{{ route('registrar.verification.enhance-photo', $application) }}">
                                @csrf
                                <input type="hidden" name="operations[]" value="brightness">
                                <input type="hidden" name="operations[]" value="contrast">
                                <x-ui.button type="submit" size="sm" variant="outline">Enhance brightness &amp; contrast</x-ui.button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('registrar.verification.replace-photo', $application) }}" enctype="multipart/form-data" class="mt-4 space-y-2 rounded-lg border border-gray-200 bg-gray-50 p-3">
                            @csrf
                            <label class="block text-xs font-semibold text-gray-700">Replace with edited 1×1 white-polo photo</label>
                            <input type="file" name="photo" accept="image/jpeg,image/png" required class="block w-full text-xs text-gray-600 file:mr-2 file:rounded-md file:border-0 file:bg-cvsu-green-50 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-cvsu-green-dark">
                            <x-ui.button type="submit" size="sm" variant="outline" class="w-full justify-center">Upload finalized 1×1 photo</x-ui.button>
                        </form>
                    @elseif ($photoDoc)
                        <p class="text-xs text-amber-700">Photo record exists, but the file is missing from server storage (e.g. after a redeploy). Please request a photo correction.</p>
                    @else
                        <p class="text-xs text-gray-500">No photo uploaded.</p>
                    @endif
                </x-ui.card>

                <x-ui.card title="Submitted e-signature">
                    @if ($sigDoc)
                        <div class="grid min-h-28 place-items-center rounded-lg border border-gray-200 bg-white p-3">
                            <img src="{{ route('registrar.documents.show', $sigDoc) }}" alt="Student e-signature" class="max-h-28 object-contain">
                        </div>
                    @else
                        <p class="text-xs text-gray-500">No signature uploaded.</p>
                    @endif
                </x-ui.card>

                <x-ui.card title="Verification checklist">
                    <x-slot:actions>
                        <button type="button" x-on:click="selectAll()" class="rounded-md bg-cvsu-green-50 px-2.5 py-1 text-xs font-semibold text-cvsu-green" x-text="all ? 'Unselect all' : 'Select all'"></button>
                    </x-slot:actions>
                    <div class="space-y-3 text-sm">
                        <label class="flex items-start gap-2.5"><input type="checkbox" x-model="c.photo" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-cvsu-green"><span>Photo meets 1x1 requirements</span></label>
                        <label class="flex items-start gap-2.5"><input type="checkbox" x-model="c.signature" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-cvsu-green"><span>E-signature is clear and readable</span></label>
                        <label class="flex items-start gap-2.5"><input type="checkbox" x-model="c.info" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-cvsu-green"><span>Student &amp; Guardian details are accurate</span></label>
                    </div>
                </x-ui.card>

                <x-ui.card title="Decision">
                    <form method="POST" action="{{ route('registrar.verification.decide', $application) }}" class="space-y-4">
                        @csrf
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
                            <p class="mb-2 text-xs font-semibold text-gray-700">Items to flag if requesting correction:</p>
                            <div class="grid grid-cols-2 gap-2 text-xs text-gray-700">
                                @foreach ([
                                    'photo' => '1x1 Photo',
                                    'signature' => 'E-signature',
                                    'guardian' => 'Guardian info',
                                    'address' => 'Home address',
                                    'blood_type' => 'Blood type',
                                    'affidavit' => 'Affidavit of Loss',
                                ] as $flagKey => $flagLabel)
                                    <label class="flex items-center gap-1.5">
                                        <input type="checkbox" name="flagged_items[]" value="{{ $flagKey }}" class="h-3.5 w-3.5 rounded border-gray-300 text-cvsu-green">
                                        <span>{{ $flagLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <x-ui.textarea label="Remarks (required for correction / rejection)" name="remarks" rows="3"></x-ui.textarea>
                        <div class="grid gap-2">
                            <x-ui.button type="submit" name="decision" value="approved" x-bind:disabled="!all"><x-ui.icon name="check" /> Approve &amp; issue QR</x-ui.button>
                            <x-ui.button type="submit" name="decision" value="needs_correction" variant="outline">Request correction</x-ui.button>
                            <x-ui.button type="submit" name="decision" value="rejected" variant="danger-outline">Reject application</x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            </div>

            {{-- On-the-spot Edit Modal --}}
            <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
                <div class="w-full max-w-xl rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <h2 class="text-lg font-semibold text-cvsu-ink">Edit student details (On-the-spot)</h2>
                        <button type="button" x-on:click="editOpen = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100">&times;</button>
                    </div>
                    <form method="POST" action="{{ route('registrar.verification.spot-edit', $application) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                        @csrf
                        <x-ui.field label="First name" name="first_name" :value="$application->first_name" />
                        <x-ui.field label="Last name" name="last_name" :value="$application->last_name" />
                        <div class="sm:col-span-2"><x-ui.program-select label="Program" name="program" :value="$application->program" /></div>
                        <x-ui.field label="Sex" name="sex" :value="$application->sex" />
                        <x-ui.field label="Blood type" name="blood_type" :value="$application->blood_type" />
                        <x-ui.field label="Guardian name" name="guardian_name" :value="$application->guardian_name" />
                        <x-ui.field label="Guardian contact" name="guardian_contact" :value="$application->guardian_contact" />
                        <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                            <x-ui.button type="button" variant="outline" x-on:click="editOpen = false">Cancel</x-ui.button>
                            <x-ui.button type="submit">Save changes</x-ui.button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</x-layouts.portal>
