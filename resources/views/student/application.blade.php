<x-layouts.portal role="student" active="application" title="ID application">
@if (! empty($activeApplication))
    @php
        $activeStatus = $activeApplication->status->value;
        $activeSched = $activeApplication->activeSchedule;
    @endphp
    <x-ui.page-header title="ID application in progress" subtitle="You already have an active student ID application."
        :crumbs="[['Dashboard', route('student.dashboard')], ['ID application', null]]" />

    <x-ui.card class="max-w-2xl border-l-4 border-l-cvsu-gold">
        <div class="flex items-start justify-between gap-4">
            <div>
                <x-ui.badge :status="in_array($activeStatus, ['approved', 'scheduled']) ? 'scheduled' : ($activeStatus === 'needs_correction' ? 'correction' : ($activeStatus === 'missed' ? 'missed' : 'review'))" />
                <h2 class="mt-3 text-lg font-semibold text-cvsu-ink">
                    @if (in_array($activeStatus, ['approved', 'scheduled']))
                        Your ID application is approved and scheduled for claiming
                    @elseif ($activeStatus === 'needs_correction')
                        Your application needs a correction
                    @elseif ($activeStatus === 'missed')
                        You missed your claiming slot — reschedule required
                    @else
                        Your application is still being verified
                    @endif
                </h2>
                <p class="mt-1 text-sm text-gray-600">
                    You cannot submit a new application while an active one is still being processed or waiting for claiming.
                </p>
            </div>
        </div>

        <dl class="mt-5 grid gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm sm:grid-cols-2">
            <div><dt class="text-xs text-gray-500">Application ID</dt><dd class="font-mono font-semibold">{{ $activeApplication->public_id }}</dd></div>
            <div><dt class="text-xs text-gray-500">Submitted</dt><dd class="font-medium">{{ $activeApplication->submitted_at?->format('M j, Y · g:i A') ?? '—' }}</dd></div>
            @if ($activeSched?->claimingSlot)
                <div><dt class="text-xs text-gray-500">Claiming Date</dt><dd class="font-semibold text-cvsu-green">{{ $activeSched->claimingSlot->slot_date }} · {{ $activeSched->claimingSlot->label }}</dd></div>
                <div><dt class="text-xs text-gray-500">Reference Number</dt><dd class="font-mono font-semibold">{{ $activeSched->reference_no ?? 'Issued after approval' }}</dd></div>
            @endif
        </dl>

        <div class="mt-6 flex flex-wrap gap-3">
            @if (in_array($activeStatus, ['approved', 'scheduled', 'missed']))
                <x-ui.button href="{{ route('student.schedule') }}">Open claiming schedule &amp; slip</x-ui.button>
            @endif
            <x-ui.button variant="outline" href="{{ route('student.status') }}">View application status</x-ui.button>
        </div>
    </x-ui.card>
@else
@php
    $hasClaimedId = ($claimedApplication ?? null) !== null;
@endphp
<div x-data="{
        step: 1,
        tried: false,
        appType: '{{ $hasClaimedId ? 'replacement' : old('type', 'new') }}',
        replacementConfirmed: {{ $hasClaimedId && old('type') !== 'replacement' ? 'false' : 'true' }},
        corRequired: {{ $corRequired ? 'true' : 'false' }},
        recordMatched: false,
        lookupMessage: '',
        lookupError: '',
        f: {
            student_number: '{{ old('student_number', $user->student_number ?? '') }}',
            last_name: '{{ old('last_name', '') }}',
            first_name: '{{ old('first_name', '') }}',
            middle_name: '{{ old('middle_name', '') }}',
            program: '{{ old('program', '') }}',
            sex: '{{ old('sex', '') }}',
            blood_type: '{{ old('blood_type', '') }}',
            province_code: '',
            province_name: '{{ old('province', '') }}',
            city_code: '',
            city_name: '{{ old('city_municipality', '') }}',
            barangay: '{{ old('barangay', '') }}',
            street: '{{ old('street_address', '') }}',
            guardian_name: '{{ old('guardian_name', '') }}',
            guardian_contact: '{{ old('guardian_contact', '') }}',
            cashier_or_number: '{{ old('cashier_or_number', '') }}'
        },
        provinces: [],
        cities: [],
        barangays: [],
        loadingCities: false,
        loadingBarangays: false,
        affidavitName: null,
        corName: null,
        photo: null,
        signature: null,
        dbSlots: [],
        calYear: {{ now()->year }},
        calMonth: {{ now()->month }},
        claimingDate: '',
        claimingSlotId: '{{ old('claiming_slot_id', '') }}',
        claimingSlotLabel: '',
        agree: false,
        confirmSubmitModal: false,
        submitting: false,
        submitError: '',
        async init() {
            try {
                const [provRes, slotsRes] = await Promise.all([
                    fetch('/data/psgc/provinces.json'),
                    fetch('{{ route('student.claiming.slots') }}')
                ]);
                if (provRes.ok) this.provinces = await provRes.json();
                if (slotsRes.ok) {
                    const payload = await slotsRes.json();
                    this.dbSlots = payload.slots || [];
                }
            } catch (e) {}

            if (this.f.student_number.trim() && !this.f.last_name) {
                await this.findRecord();
            }
        },
        async onProvinceChange() {
            const prov = this.provinces.find(p => p.code === this.f.province_code);
            this.f.province_name = prov ? prov.name : '';
            this.f.city_code = '';
            this.f.city_name = '';
            this.f.barangay = '';
            this.cities = [];
            this.barangays = [];
            if (!this.f.province_code) return;
            this.loadingCities = true;
            try {
                const res = await fetch('/data/psgc/cities/' + this.f.province_code + '.json');
                if (res.ok) this.cities = await res.json();
            } catch (e) {}
            this.loadingCities = false;
        },
        async onCityChange() {
            const city = this.cities.find(c => c.code === this.f.city_code);
            this.f.city_name = city ? city.name : '';
            this.f.barangay = '';
            this.barangays = [];
            if (!this.f.city_code) return;
            this.loadingBarangays = true;
            try {
                const res = await fetch('/data/psgc/barangays/' + this.f.city_code + '.json');
                if (res.ok) this.barangays = await res.json();
            } catch (e) {}
            this.loadingBarangays = false;
        },
        fullAddress() {
            return [this.f.street, this.f.barangay, this.f.city_name, this.f.province_name].filter(Boolean).join(', ');
        },
        fullIdName() {
            const mi = this.f.middle_name ? (this.f.middle_name.trim().charAt(0).toUpperCase() + '.') : '';
            return [this.f.first_name, mi, this.f.last_name].filter(Boolean).join(' ').toUpperCase();
        },
        async findRecord() {
            this.lookupMessage = '';
            this.lookupError = '';
            const sn = this.f.student_number.trim();
            if (!sn) return;
            try {
                const res = await fetch('{{ route('student.enrollment.lookup') }}?student_number=' + encodeURIComponent(sn));
                const data = await res.json();
                if (!res.ok || !data.found) {
                    this.recordMatched = false;
                    this.lookupError = data.message || 'Student number not found in the CvSU enrollment record.';
                    return;
                }
                const r = data.record;
                this.f.last_name = r.last_name || '';
                this.f.first_name = r.first_name || '';
                this.f.middle_name = r.middle_name || '';
                this.f.program = r.program || '';
                if (r.sex) this.f.sex = r.sex;
                if (r.blood_type) this.f.blood_type = r.blood_type;
                if (r.guardian_name) this.f.guardian_name = r.guardian_name;
                if (r.guardian_contact) this.f.guardian_contact = r.guardian_contact;
                this.recordMatched = true;
                this.lookupMessage = 'Official CvSU enrollment record matched! Details appearing on your physical ID are autofilled below.';
            } catch (e) {
                this.lookupError = 'Unable to query enrollment records right now.';
            }
        },
        resetLookup() {
            this.recordMatched = false;
            this.lookupMessage = '';
            this.lookupError = '';
        },
        monthLabel() {
            return new Date(this.calYear, this.calMonth - 1, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
        },
        prevMonth() {
            if (this.calMonth === 1) { this.calMonth = 12; this.calYear--; } else { this.calMonth--; }
        },
        nextMonth() {
            if (this.calMonth === 12) { this.calMonth = 1; this.calYear++; } else { this.calMonth++; }
        },
        slotsForDate(iso) {
            return this.dbSlots.filter(s => s.slot_date === iso);
        },
        calendarCells() {
            const firstDow = new Date(this.calYear, this.calMonth - 1, 1).getDay();
            const total = new Date(this.calYear, this.calMonth, 0).getDate();
            const cells = [];
            for (let i = 0; i < firstDow; i++) cells.push(null);
            for (let d = 1; d <= total; d++) {
                const iso = `${this.calYear}-${String(this.calMonth).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                const daySlots = this.slotsForDate(iso);
                const openSlots = daySlots.filter(s => s.is_open && s.remaining > 0);
                const am = daySlots.find(s => s.label === 'AM');
                const pm = daySlots.find(s => s.label === 'PM');
                const blockedReason = daySlots.length === 0
                    ? 'Unavailable'
                    : (openSlots.length === 0 ? (daySlots[0].blocked_reason || 'Full / Closed') : '');
                cells.push({
                    day: d,
                    iso,
                    blocked: openSlots.length === 0,
                    blockedReason,
                    amRemaining: am ? (am.is_open ? am.remaining : 0) : 0,
                    pmRemaining: pm ? (pm.is_open ? pm.remaining : 0) : 0,
                });
            }
            return cells;
        },
        selectCalendarDate(cell) {
            if (!cell || cell.blocked) return;
            this.claimingDate = cell.iso;
            this.claimingSlotId = '';
            this.claimingSlotLabel = '';
        },
        pickSlot(slot) {
            if (!slot.is_open || slot.remaining <= 0) return;
            this.claimingSlotId = String(slot.id);
            this.claimingSlotLabel = `${slot.label} (${slot.starts_at} – ${slot.ends_at})`;
        },
        canNext() {
            if (this.step === 1) {
                return this.recordMatched && !!(
                    this.f.last_name && this.f.first_name && this.f.program &&
                    this.f.sex && this.f.blood_type && this.f.province_name &&
                    this.f.city_name && this.f.barangay && this.f.street.trim() &&
                    this.f.guardian_name.trim() && this.f.guardian_contact.trim()
                );
            }
            if (this.step === 2) {
                if (this.appType === 'replacement') {
                    return !!(this.affidavitName && this.f.cashier_or_number.trim());
                }
                return this.corRequired ? !!this.corName : true;
            }
            if (this.step === 3) { return !!(this.photo && this.photo.ok); }
            if (this.step === 4) { return !!(this.signature && this.signature.ok); }
            if (this.step === 5) { return !!this.claimingSlotId; }
            if (this.step === 6) { return !!this.agree; }
            return true;
        },
        next() {
            this.tried = true;
            if (this.canNext()) {
                this.step++;
                this.tried = false;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
        back() { this.step--; this.tried = false; this.submitError = ''; },
        prepareSubmit() {
            this.submitError = '';
            const form = this.$refs.applicationForm;
            if (!form) return;
            const findConsent = (name) => Array.from(form.querySelectorAll('input[type=checkbox]')).find(el => el.name === name);

            const step4Consent = findConsent('consents[photo_and_signature_processing]');
            if (step4Consent && !step4Consent.checked) {
                this.step = 4;
                this.submitError = 'Please tick the photo and e-signature processing consent checkbox in Step 4 before submitting.';
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            const step5Consent = findConsent('consents[claiming_and_printing]');
            if (step5Consent && !step5Consent.checked) {
                this.step = 5;
                this.submitError = 'Please tick the claiming and printing consent checkbox in Step 5 before submitting.';
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            const step6Consent = findConsent('consents[id_application_processing]');
            if (step6Consent && !step6Consent.checked) {
                this.submitError = 'Please tick the ID application processing consent checkbox above before submitting.';
                return;
            }

            if (!this.agree) {
                this.submitError = 'Please confirm that the information you provided is true.';
                return;
            }

            this.confirmSubmitModal = true;
        },
        confirmAndSubmit() {
            if (this.submitting) return;
            this.submitting = true;
            this.$refs.applicationForm.submit();
        }
    }">
    <x-ui.page-header title="Apply for your student ID" subtitle="Only details printed on your physical CvSU ID are collected. Fields marked * are required."
        :crumbs="[['Dashboard', route('student.dashboard')], ['ID application', null]]">
        <x-slot:actions>
            @if ($hasClaimedId)
                <span class="inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800">
                    Lost ID Replacement
                </span>
            @else
                <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-xs">
                    <button type="button" x-on:click="appType = 'new'"
                        :class="appType === 'new' ? 'bg-cvsu-green text-white font-semibold' : 'text-gray-600 hover:text-cvsu-ink'"
                        class="rounded-md px-3 py-1.5 transition">New ID</button>
                    <button type="button" x-on:click="appType = 'replacement'"
                        :class="appType === 'replacement' ? 'bg-amber-600 text-white font-semibold' : 'text-gray-600 hover:text-cvsu-ink'"
                        class="rounded-md px-3 py-1.5 transition">Lost ID Replacement</button>
                </div>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6" title="Please check your submission">
            <ul class="list-disc pl-5 text-xs">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($hasClaimedId)
        <div x-show="!replacementConfirmed" x-cloak class="mx-auto max-w-2xl">
            <x-ui.card class="border-l-4 border-l-amber-500">
                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-amber-800">
                    Existing Claimed ID Found
                </span>
                <h2 class="mt-3 text-lg font-semibold text-cvsu-ink">Did you lose or damage your student ID?</h2>
                <p class="mt-1.5 text-sm text-gray-600">
                    Our records show that your CvSU Student ID ({{ $claimedApplication->public_id }}) has already been claimed.
                    Students who already hold an ID may only apply for a <strong>Lost ID Replacement</strong> (requires an Affidavit of Loss and Cashier Official Receipt).
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <x-ui.button type="button" x-on:click="appType = 'replacement'; replacementConfirmed = true">
                        Yes — Apply for Lost ID Replacement
                    </x-ui.button>
                    <x-ui.button variant="outline" href="{{ route('student.dashboard') }}">
                        Back to Dashboard
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endif

    <div x-show="replacementConfirmed" x-cloak>
    <x-ui.card class="mb-6">
        <ol class="grid grid-cols-2 gap-3 text-center text-xs sm:grid-cols-3 lg:grid-cols-6" aria-label="Form steps">
            @foreach(['Student & Guardian Info', 'Requirements', '1x1 photo', 'E-signature', 'Claiming schedule', 'Review & ID preview'] as $i => $l)
                <li>
                    <span class="mx-auto flex h-8 w-8 items-center justify-center rounded-full text-xs font-semibold"
                          :class="step > {{ $i + 1 }} ? 'bg-cvsu-green text-white' : (step === {{ $i + 1 }} ? 'border-2 border-cvsu-green bg-white text-cvsu-green' : 'bg-gray-100 text-gray-500')">
                        <span x-show="step > {{ $i + 1 }}"><x-ui.icon name="check" /></span><span x-show="step <= {{ $i + 1 }}">{{ $i + 1 }}</span>
                    </span>
                    <span class="mt-1.5 block leading-tight" :class="step >= {{ $i + 1 }} ? 'font-medium text-cvsu-ink' : 'text-gray-500'">{{ $l }}</span>
                </li>
            @endforeach
        </ol>
    </x-ui.card>

    <form x-ref="applicationForm" method="POST" action="{{ route('student.application.store') }}" enctype="multipart/form-data" class="mx-auto max-w-4xl" x-on:input="window.__cvsuAppDirty = true" x-on:change="window.__cvsuAppDirty = true" x-on:submit="window.__cvsuAppDirty = false">
        @csrf
        <input type="hidden" name="type" x-bind:value="appType">
        <input type="hidden" name="province" x-bind:value="f.province_name">
        <input type="hidden" name="city_municipality" x-bind:value="f.city_name">
        <input type="hidden" name="claiming_slot_id" x-bind:value="claimingSlotId">
        <input type="hidden" name="signature_data" x-bind:value="(signature && signature.src && signature.src.startsWith('data:image/png')) ? signature.src : ''">

        {{-- Step 1: Student Info & Guardian Info --}}
        <div x-show="step === 1" class="space-y-6">
            <x-ui.card title="Section 1 · Student Information (Printed on ID)">
                <div class="mb-5">
                    <h3 class="mb-2 text-sm font-semibold text-cvsu-ink">Find your official CvSU record</h3>
                    <div class="grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                        <x-ui.field label="Student number *" name="student_number" x-model="f.student_number"
                            x-on:input="resetLookup()" placeholder="Enter your student number"
                            hint="Matched against official CvSU enrollment records."
                            error-when="tried && !recordMatched" error-text="Find your CvSU record before continuing." />
                        <x-ui.button type="button" x-on:click="findRecord()" x-bind:disabled="!f.student_number.trim()">Find my CvSU record</x-ui.button>
                    </div>
                    <p x-show="lookupMessage" x-cloak class="mt-3 flex items-start gap-2 rounded-lg border border-cvsu-green/15 bg-cvsu-green-50 p-3 text-xs font-medium text-cvsu-green-dark">
                        <x-ui.icon name="check" class="h-4 w-4 shrink-0" /><span x-text="lookupMessage"></span>
                    </p>
                    <p x-show="lookupError" x-cloak role="alert" class="mt-3 text-xs font-medium text-red-700" x-text="lookupError"></p>
                </div>

                <div x-show="recordMatched" x-cloak class="grid gap-4 border-t border-gray-100 pt-5 sm:grid-cols-2">
                    <x-ui.field label="Last name *" name="last_name" x-model="f.last_name" readonly />
                    <x-ui.field label="First name *" name="first_name" x-model="f.first_name" readonly />
                    <x-ui.field label="Middle name / initial" name="middle_name" x-model="f.middle_name" readonly />
                    <x-ui.program-select
                        label="Program *"
                        name="program"
                        x-model="f.program"
                        required
                        hint="Autofilled from your CvSU record; select your official degree program if needed."
                        error-when="tried && !f.program"
                        error-text="Select your CvSU degree program."
                    />

                    <div>
                        <label for="sex" class="mb-1.5 block text-sm font-medium text-gray-700">Sex *</label>
                        <select id="sex" name="sex" x-model="f.sex" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25">
                            <option value="">Select sex</option>
                            <option value="Female">Female</option>
                            <option value="Male">Male</option>
                        </select>
                        <p x-show="tried && !f.sex" x-cloak class="mt-1 text-xs text-red-600">Select your sex.</p>
                    </div>

                    <div>
                        <label for="blood_type" class="mb-1.5 block text-sm font-medium text-gray-700">Blood Type *</label>
                        <select id="blood_type" name="blood_type" x-model="f.blood_type" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25">
                            <option value="">Select blood type</option>
                            @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'A', 'B', 'AB', 'O', 'Unknown'] as $bt)
                                <option value="{{ $bt }}">{{ $bt }}</option>
                            @endforeach
                        </select>
                        <p x-show="tried && !f.blood_type" x-cloak class="mt-1 text-xs text-red-600">Select your blood type.</p>
                    </div>

                    {{-- Cascading Philippine Address Dropdown --}}
                    <div class="sm:col-span-2 rounded-xl border border-gray-200 bg-gray-50/70 p-4">
                        <p class="mb-3 text-sm font-semibold text-cvsu-ink">Home Address (All Philippine Locations) *</p>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label for="province" class="mb-1 block text-xs font-medium text-gray-700">Province *</label>
                                <select id="province" x-model="f.province_code" x-on:change="onProvinceChange()"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25">
                                    <option value="">Select province</option>
                                    <template x-for="p in provinces" :key="p.code">
                                        <option :value="p.code" x-text="p.name"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label for="city" class="mb-1 block text-xs font-medium text-gray-700">City / Municipality *</label>
                                <select id="city" x-model="f.city_code" x-on:change="onCityChange()" :disabled="!f.province_code || loadingCities"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25 disabled:bg-gray-100">
                                    <option value="" x-text="loadingCities ? 'Loading cities...' : 'Select city / municipality'"></option>
                                    <template x-for="c in cities" :key="c.code">
                                        <option :value="c.code" x-text="c.name"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label for="barangay" class="mb-1 block text-xs font-medium text-gray-700">Barangay *</label>
                                <select id="barangay" name="barangay" x-model="f.barangay" :disabled="!f.city_code || loadingBarangays"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25 disabled:bg-gray-100">
                                    <option value="" x-text="loadingBarangays ? 'Loading barangays...' : 'Select barangay'"></option>
                                    <template x-for="b in barangays" :key="b">
                                        <option :value="b" x-text="b"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                        <div class="mt-3">
                            <x-ui.field label="House No. / Street / Subdivision *" name="street_address" x-model="f.street"
                                placeholder="e.g., Blk 4 Lot 12 Greenville Homes Subdivision"
                                hint="Combined with your Barangay, City/Municipality, and Province on the back of your ID." />
                        </div>
                        <p x-show="tried && !(f.province_name && f.city_name && f.barangay && f.street.trim())" x-cloak class="mt-2 text-xs text-red-600">
                            Complete Province, City/Municipality, Barangay, and House No./Street.
                        </p>
                    </div>
                </div>
            </x-ui.card>

            {{-- Section 2: Guardian Information --}}
            <x-ui.card title="Section 2 · Guardian / Emergency Contact Information" x-show="recordMatched" x-cloak>
                <p class="mb-4 text-xs text-gray-500">Printed inside the "In Case of Emergency Please Contact" box on the back of your ID.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field label="Name of Guardian *" name="guardian_name" x-model="f.guardian_name" placeholder="e.g., Maria C. Dela Cruz"
                        error-when="tried && !f.guardian_name.trim()" error-text="Enter your guardian's full name." />
                    <x-ui.field label="Guardian Contact No. *" name="guardian_contact" x-model="f.guardian_contact" placeholder="e.g., 0908-253-4626"
                        error-when="tried && !f.guardian_contact.trim()" error-text="Enter your guardian's contact number." />
                </div>
                <x-legal.notice-box class="mt-4" title="Why we ask">
                    Give only the contact details of a person who agreed to be your emergency contact. This is encrypted in our database and printed on the back of your ID.
                </x-legal.notice-box>
                <div class="mt-4 space-y-2.5">
                    <x-legal.consent-checkbox purpose="enrollment_data_verification" :required="true" />
                    <x-legal.consent-checkbox purpose="guardian_information" :required="true" />
                </div>
            </x-ui.card>
        </div>

        {{-- Step 2: Requirements --}}
        <x-ui.card title="Step 2 · Requirements" x-show="step === 2" x-cloak>
            <div x-show="appType === 'new'" class="space-y-4">
                <div x-show="!corRequired" class="rounded-xl border border-cvsu-green/20 bg-cvsu-green-50 p-5">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-cvsu-green text-white">
                            <x-ui.icon name="check" class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-cvsu-green-dark">No Proof of Enrollment Required</p>
                            <p class="mt-1 text-sm text-gray-700">Your `@cvsu.edu.ph` account &amp; official student record verify eligibility automatically. Click <span class="font-semibold">Continue</span> to proceed.</p>
                        </div>
                    </div>
                </div>

                <div x-show="corRequired" x-on:file-change="corName = $event.detail.name">
                    <x-ui.upload label="Certificate of Registration (COR) *" name="cor" accept=".pdf,.jpg,.jpeg,.png" hint="PDF, JPG or PNG · up to 5 MB" />
                    <p x-show="tried && corRequired && !corName" x-cloak class="mt-2 text-xs text-red-600">Please upload your Certificate of Registration.</p>
                </div>
            </div>

            <div x-show="appType === 'replacement'" x-cloak class="space-y-4">
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                    <span class="font-semibold">Lost ID Replacement:</span> Upload your notarized <span class="font-semibold">Affidavit of Loss</span> and enter your <span class="font-semibold">Cashier Official Receipt (OR) Number</span> (recorded for verification only; no online payment).
                </div>
                <x-ui.field label="Cashier OR Number *" name="cashier_or_number" x-model="f.cashier_or_number" placeholder="e.g., OR-2026-00412"
                    error-when="tried && appType === 'replacement' && !f.cashier_or_number.trim()" error-text="Enter your Cashier OR number." />
                <div x-on:file-change="affidavitName = $event.detail.name">
                    <x-ui.upload label="Affidavit of Loss *" name="affidavit" accept=".pdf,.jpg,.jpeg,.png" hint="PDF, JPG or PNG · up to 5 MB" />
                </div>
                <p x-show="tried && appType === 'replacement' && !affidavitName" x-cloak class="mt-2 text-xs text-red-600">Please upload your Affidavit of Loss to continue.</p>
                <div class="mt-3">
                    <x-legal.consent-checkbox purpose="lost_id_affidavit" :required="false" />
                </div>
            </div>
        </x-ui.card>

        {{-- Step 3: 1x1 Photo --}}
        <x-ui.card title="Step 3 · 1x1 photo" x-show="step === 3" x-cloak>
            <div x-on:photo-change="photo = $event.detail"><x-ui.photo-upload /></div>
            <p x-show="tried && !(photo && photo.ok)" x-cloak class="mt-3 text-xs text-red-600">Upload a JPG photo that passes all checks to continue.</p>
        </x-ui.card>

        {{-- Step 4: E-signature --}}
        <x-ui.card title="Step 4 · E-signature" x-show="step === 4" x-cloak>
            <div x-on:signature-change="signature = $event.detail"><x-ui.signature-upload name="signature_file" /></div>
            <p x-show="tried && !(signature && signature.ok)" x-cloak class="mt-3 text-xs text-red-600">Upload or draw a valid signature before continuing.</p>
            <div class="mt-4">
                <x-legal.consent-checkbox purpose="photo_and_signature_processing" :required="true" />
            </div>
        </x-ui.card>

        {{-- Step 5: Claiming Calendar (Live DB Slots) --}}
        <x-ui.card title="Step 5 · Provisional claiming slot hold (60 AM / 60 PM)" x-show="step === 5" x-cloak>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <select x-model.number="calMonth" aria-label="Select month" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-semibold text-cvsu-ink focus:border-cvsu-green focus:outline-none">
                            @foreach (range(1, 12) as $m)
                                <option value="{{ $m }}">{{ \Carbon\Carbon::create(2026, $m, 1)->format('F') }}</option>
                            @endforeach
                        </select>
                        <div class="inline-flex items-center rounded-lg border border-gray-300 bg-white">
                            <button type="button" x-on:click="calYear = Math.max(2000, Number(calYear || {{ now()->year }}) - 1)" aria-label="Previous year" class="px-2 py-1.5 text-xs font-bold text-gray-600 hover:bg-gray-50">−</button>
                            <input type="number" x-model.number="calYear" min="2000" max="2100" aria-label="Enter year"
                                class="w-16 border-x border-gray-200 bg-white px-1.5 py-1.5 text-center text-sm font-semibold text-cvsu-ink focus:outline-none">
                            <button type="button" x-on:click="calYear = Math.min(2100, Number(calYear || {{ now()->year }}) + 1)" aria-label="Next year" class="px-2 py-1.5 text-xs font-bold text-gray-600 hover:bg-gray-50">+</button>
                        </div>
                        <button type="button" x-on:click="calYear = {{ now()->year }}; calMonth = {{ now()->month }}"
                            class="rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1.5 text-xs font-semibold text-gray-700 hover:border-cvsu-green hover:text-cvsu-green">
                            Today
                        </button>
                    </div>
                    <p class="mt-1.5 text-xs text-gray-500">Your slot is held provisionally and confirmed with a QR reference after Registrar approval.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" x-on:click="prevMonth()" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">&larr; Prev</button>
                    <button type="button" x-on:click="nextMonth()" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">Next &rarr;</button>
                </div>
            </div>

            <div class="mt-4">
                <div class="grid grid-cols-7 gap-2 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                    <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                </div>
                <div class="mt-2 grid grid-cols-7 gap-2">
                    <template x-for="(cell, idx) in calendarCells()" :key="idx">
                        <div class="min-h-20 sm:min-h-24">
                            <template x-if="cell">
                                <button type="button" x-on:click="selectCalendarDate(cell)"
                                    :disabled="cell.blocked"
                                    :class="[
                                        claimingDate === cell.iso ? 'border-2 border-cvsu-green bg-cvsu-green-50 ring-2 ring-cvsu-green/25' :
                                        (cell.blocked ? 'border-gray-200 bg-gray-100 text-gray-400 cursor-not-allowed' : 'border-gray-200 bg-white hover:border-cvsu-green hover:bg-cvsu-green-50/30 cursor-pointer')
                                    ]"
                                    class="flex h-full w-full flex-col justify-between rounded-xl border p-2 text-left transition">
                                    <span class="text-sm font-bold" x-text="cell.day"></span>
                                    <div class="space-y-0.5 text-[10px] leading-tight">
                                        <span x-show="cell.blocked" class="line-clamp-2 block font-medium text-red-600/80" x-text="cell.blockedReason"></span>
                                        <span x-show="!cell.blocked" class="block font-semibold text-cvsu-green" x-text="'AM: ' + cell.amRemaining"></span>
                                        <span x-show="!cell.blocked" class="block font-semibold text-amber-700" x-text="'PM: ' + cell.pmRemaining"></span>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <div class="mt-6" x-show="claimingDate && slotsForDate(claimingDate).length" x-cloak>
                <h3 class="text-sm font-semibold text-cvsu-ink">Choose your session for <span class="text-cvsu-green" x-text="claimingDate"></span></h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <template x-for="slot in slotsForDate(claimingDate)" :key="slot.id">
                        <button type="button" x-on:click="pickSlot(slot)"
                            x-bind:disabled="!slot.is_open || slot.remaining === 0"
                            x-bind:class="claimingSlotId === String(slot.id) ? 'border-2 border-cvsu-green bg-cvsu-green-50 ring-2 ring-cvsu-green/20' : 'border border-gray-200 bg-white hover:border-cvsu-green'"
                            class="rounded-xl p-4 text-left transition disabled:cursor-not-allowed disabled:opacity-50">
                            <div class="flex items-center justify-between">
                                <span class="text-base font-bold text-cvsu-ink" x-text="slot.label + ' Session'"></span>
                                <span class="rounded-full bg-cvsu-green-50 px-2.5 py-0.5 text-xs font-semibold text-cvsu-green" x-text="slot.remaining + ' / ' + slot.capacity + ' slots'"></span>
                            </div>
                            <p class="mt-1 text-sm text-gray-600" x-text="slot.starts_at + ' – ' + slot.ends_at"></p>
                        </button>
                    </template>
                </div>
            </div>
            <p x-show="tried && step === 5 && !canNext()" x-cloak class="mt-3 text-sm text-red-600">Select an available date and AM/PM session.</p>
            <x-legal.notice-box class="mt-4" title="Claiming slip privacy">
                Your claiming slip and QR code contain only your claiming reference number (never your address, guardian, or documents).
            </x-legal.notice-box>
            <div class="mt-3">
                <x-legal.consent-checkbox purpose="claiming_and_printing" :required="true" />
            </div>
        </x-ui.card>

        {{-- Step 6: Review & Submit --}}
        <div x-show="step === 6" x-cloak class="grid gap-6 lg:grid-cols-5">
            <x-ui.card title="Review and confirm" class="lg:col-span-3">
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs text-gray-500">Application type</dt><dd class="font-medium" x-text="appType === 'new' ? 'New Student ID' : 'Lost ID Replacement'"></dd></div>
                    <div><dt class="text-xs text-gray-500">Student number</dt><dd class="font-mono font-medium" x-text="f.student_number"></dd></div>
                    <div><dt class="text-xs text-gray-500">Name on ID</dt><dd class="font-medium" x-text="fullIdName()"></dd></div>
                    <div><dt class="text-xs text-gray-500">Program</dt><dd class="font-medium" x-text="f.program"></dd></div>
                    <div><dt class="text-xs text-gray-500">Sex · Blood Type</dt><dd class="font-medium" x-text="f.sex + ' · ' + f.blood_type"></dd></div>
                    <div><dt class="text-xs text-gray-500">Guardian</dt><dd class="font-medium" x-text="f.guardian_name + ' (' + f.guardian_contact + ')'"></dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Home address</dt><dd class="font-medium" x-text="fullAddress()"></dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Provisional slot hold</dt><dd class="font-medium" x-text="claimingDate + ' · ' + claimingSlotLabel"></dd></div>
                </dl>
                <div class="mt-5 space-y-3">
                    <x-legal.consent-checkbox purpose="id_application_processing" :required="true" />
                    <label class="flex items-start gap-2 rounded-lg bg-gray-50 p-3 text-sm text-gray-700">
                        <input type="checkbox" name="agree" value="1" x-model="agree" class="mt-0.5 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green">
                        I confirm the information I gave is true and I am the person in the photo.
                    </label>
                </div>
            </x-ui.card>

            <x-ui.card class="lg:col-span-2">
                <x-ui.id-card-preview
                    :reactive="true"
                    student-number="f.student_number"
                    full-name="fullIdName()"
                    program="f.program"
                    photo-src="photo ? (photo.croppedSrc || photo.src) : null"
                    signature-src="signature ? signature.src : null"
                    guardian-name="f.guardian_name"
                    guardian-contact="f.guardian_contact"
                    address="fullAddress()"
                    sex="f.sex"
                    blood-type="f.blood_type"
                />
            </x-ui.card>
        </div>

        <div x-show="submitError" x-cloak role="alert" class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700" x-text="submitError"></div>

        <div class="sticky bottom-[4.5rem] z-10 mt-5 flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white/95 p-3 shadow-sm backdrop-blur-xs md:static md:border-0 md:bg-transparent md:p-0 md:shadow-none">
            <div><x-ui.button variant="outline" x-show="step > 1" x-on:click="back()">Back</x-ui.button></div>
            <div class="flex gap-2">
                <x-ui.button type="button" x-show="step < 6" x-on:click="next()">Continue <x-ui.icon name="arrow-right" /></x-ui.button>
                <x-ui.button type="button" x-show="step === 6" x-cloak x-bind:disabled="!agree || submitting" x-on:click="prepareSubmit()">Submit application</x-ui.button>
            </div>
        </div>
    </form>
    </div>

    {{-- Submit Confirmation Modal --}}
    <div
        x-show="confirmSubmitModal"
        x-cloak
        @keydown.escape.window="if (!submitting) confirmSubmitModal = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="submit-confirm-title"
    >
        <div @click.outside="if (!submitting) confirmSubmitModal = false" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="inline-flex items-center rounded-full bg-cvsu-green-50 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-cvsu-green-dark">
                        Final Confirmation
                    </span>
                    <h2 id="submit-confirm-title" class="mt-2 text-lg font-semibold text-gray-900">Submit your ID application?</h2>
                </div>
                <button type="button" @click="if (!submitting) confirmSubmitModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600" aria-label="Close modal">✕</button>
            </div>

            <p class="mt-2 text-xs leading-relaxed text-gray-600">
                Please verify your details below. Once submitted, your application enters Registrar verification and your claiming slot is provisionally held.
            </p>

            <dl class="mt-4 space-y-2 rounded-xl border border-gray-200 bg-gray-50 p-3.5 text-xs">
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">Student number</dt>
                    <dd class="font-mono font-semibold text-gray-900" x-text="f.student_number"></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">Name on ID</dt>
                    <dd class="font-semibold text-gray-900 text-right" x-text="fullIdName()"></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">Claiming hold</dt>
                    <dd class="font-semibold text-cvsu-green-dark text-right" x-text="claimingDate + ' · ' + claimingSlotLabel"></dd>
                </div>
            </dl>

            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" @click="if (!submitting) confirmSubmitModal = false" :disabled="submitting" class="min-h-[42px] rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-50">
                    Review again
                </button>
                <button type="button" @click="confirmAndSubmit()" :disabled="submitting" class="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-lg bg-cvsu-green px-4 py-2 text-xs font-semibold text-white hover:bg-cvsu-green-dark disabled:opacity-70">
                    <svg x-show="submitting" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    <span x-text="submitting ? 'Submitting application...' : 'Confirm &amp; Submit'"></span>
                </button>
            </div>
        </div>
    </div>
</div>
@endif
</x-layouts.portal>
