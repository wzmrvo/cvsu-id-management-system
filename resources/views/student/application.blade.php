<x-layouts.portal role="student" active="application" title="ID application">
<div x-data="{
        step: 1,
        tried: false,
        appType: 'new',
        recordMatched: false,
        lookupMessage: '',
        lookupError: '',
        defaultRecords: [
            {
                student_number: '202406340',
                last_name: 'Peliña',
                first_name: 'Loraine',
                middle_name: 'R.',
                program: 'Bachelor of Science in Information Technology',
                sex: 'Female',
                blood_type: 'O',
                guardian_name: 'Dana Peliña',
                guardian_contact: '0908-253-4626'
            },
            {
                student_number: '2024-10352',
                last_name: 'Santos',
                first_name: 'Juan Miguel',
                middle_name: 'D.',
                program: 'Bachelor of Science in Information Technology',
                sex: 'Male',
                blood_type: 'A+',
                guardian_name: 'Elena Santos',
                guardian_contact: '0917-555-0192'
            }
        ],
        records: [],
        f: {
            student_number: '',
            last_name: '',
            first_name: '',
            middle_name: '',
            program: '',
            sex: '',
            blood_type: '',
            province_code: '',
            province_name: '',
            city_code: '',
            city_name: '',
            barangay: '',
            street: '',
            guardian_name: '',
            guardian_contact: ''
        },
        provinces: [],
        cities: [],
        barangays: [],
        loadingCities: false,
        loadingBarangays: false,
        affidavit: null,
        photo: null,
        signature: null,
        calYear: 2026,
        calMonth: 12,
        claimingDate: '',
        claimingBatch: '',
        minClaimingDate: window.claimingSchedule.getMinimumClaimingDate(),
        availableBatches: [],
        agree: false,
        async init() {
            let imported = [];
            try {
                imported = JSON.parse(localStorage.getItem('cvsu_imported_students') || '[]');
            } catch (e) {}
            this.records = [...imported, ...this.defaultRecords];

            const minParts = this.minClaimingDate.split('-').map(Number);
            if (minParts.length === 3) {
                this.calYear = minParts[0];
                this.calMonth = minParts[1];
            }

            try {
                const res = await fetch('/data/psgc/provinces.json');
                if (res.ok) {
                    this.provinces = await res.json();
                }
            } catch (e) {}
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
            return [this.f.street, this.f.barangay, this.f.city_name, this.f.province_name]
                .filter(Boolean)
                .join(', ');
        },
        fullIdName() {
            const mi = this.f.middle_name ? (this.f.middle_name.trim().charAt(0).toUpperCase() + '.') : '';
            return [this.f.first_name, mi, this.f.last_name].filter(Boolean).join(' ').toUpperCase();
        },
        findRecord() {
            this.lookupMessage = '';
            this.lookupError = '';
            const sn = this.f.student_number.trim();
            const match = this.records.find((record) => String(record.student_number).trim() === sn);
            if (!match) {
                this.recordMatched = false;
                this.lookupError = 'Student number not found in the CvSU student record / CSV list.';
                return;
            }
            this.f.last_name = match.last_name || '';
            this.f.first_name = match.first_name || '';
            this.f.middle_name = match.middle_name || '';
            this.f.program = match.program || match.course || '';
            if (match.sex) this.f.sex = match.sex;
            if (match.blood_type) this.f.blood_type = match.blood_type;
            if (match.guardian_name) this.f.guardian_name = match.guardian_name;
            if (match.guardian_contact) this.f.guardian_contact = match.guardian_contact;
            this.recordMatched = true;
            this.lookupMessage = 'CvSU student record matched! Details appearing on your physical ID are autofilled below.';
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
        calendarCells() {
            const firstDow = new Date(this.calYear, this.calMonth - 1, 1).getDay();
            const total = new Date(this.calYear, this.calMonth, 0).getDate();
            const cells = [];
            for (let i = 0; i < firstDow; i++) cells.push(null);
            for (let d = 1; d <= total; d++) {
                const iso = `${this.calYear}-${String(this.calMonth).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                const blockedReason = window.claimingSchedule.getBlockedReason(iso);
                const blocked = blockedReason !== '';
                const batches = blocked ? [] : window.claimingSchedule.getClaimingBatchesForDate(iso);
                cells.push({
                    day: d,
                    iso,
                    blocked,
                    blockedReason,
                    amRemaining: batches[0] ? batches[0].remaining : 0,
                    pmRemaining: batches[1] ? batches[1].remaining : 0,
                });
            }
            return cells;
        },
        selectCalendarDate(cell) {
            if (!cell || cell.blocked) return;
            this.claimingDate = cell.iso;
            this.claimingBatch = '';
            this.availableBatches = window.claimingSchedule.getClaimingBatchesForDate(cell.iso);
        },
        canNext() {
            if (this.step === 1) {
                return this.recordMatched && !!(
                    this.f.last_name &&
                    this.f.first_name &&
                    this.f.program &&
                    this.f.sex &&
                    this.f.blood_type &&
                    this.f.province_name &&
                    this.f.city_name &&
                    this.f.barangay &&
                    this.f.street.trim() &&
                    this.f.guardian_name.trim() &&
                    this.f.guardian_contact.trim()
                );
            }
            if (this.step === 2) {
                return this.appType === 'new' ? true : !!this.affidavit;
            }
            if (this.step === 3) { return !!(this.photo && this.photo.ok); }
            if (this.step === 4) { return !!(this.signature && this.signature.ok); }
            if (this.step === 5) {
                return !!(
                    this.claimingDate &&
                    !window.claimingSchedule.isDateBlocked(this.claimingDate) &&
                    this.availableBatches.some((batch) => batch.id === this.claimingBatch && batch.remaining > 0)
                );
            }
            if (this.step === 6) { return !!this.agree; }
            return true;
        },
        selectedBatchLabel() {
            const batch = this.availableBatches.find((b) => b.id === this.claimingBatch);
            return batch ? `${batch.label} · ${batch.time}` : '';
        },
        next() {
            this.tried = true;
            if (this.canNext()) {
                this.step++;
                this.tried = false;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
        back() { this.step--; this.tried = false; }
    }">
    <x-ui.page-header title="Apply for your student ID" subtitle="Only details printed on your physical CvSU ID are collected. Fields marked * are required."
        :crumbs="[['Dashboard', '/student/dashboard'], ['ID application', null]]">
        <x-slot:actions>
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-xs">
                <button type="button" x-on:click="appType = 'new'"
                    :class="appType === 'new' ? 'bg-cvsu-green text-white font-semibold' : 'text-gray-600 hover:text-cvsu-ink'"
                    class="rounded-md px-3 py-1.5 transition">New ID</button>
                <button type="button" x-on:click="appType = 'lost'"
                    :class="appType === 'lost' ? 'bg-amber-600 text-white font-semibold' : 'text-gray-600 hover:text-cvsu-ink'"
                    class="rounded-md px-3 py-1.5 transition">Lost ID Replacement</button>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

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

    <form onsubmit="return false" class="max-w-4xl">
        {{-- Step 1: Student Info & Guardian Info (ID-only fields) --}}
        <div x-show="step === 1" class="space-y-6">
            <x-ui.card title="Section 1 · Student Information (Printed on ID)">
                <div class="mb-5">
                    <h3 class="mb-2 text-sm font-semibold text-cvsu-ink">Find your official CvSU record</h3>
                    <div class="grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                        <x-ui.field label="Student number *" name="student_number" x-model="f.student_number"
                            x-on:input="resetLookup()" placeholder="Try 202406340 or 2024-10352 (or any CSV-imported number)"
                            hint="Matched against official CvSU records imported by Registrar staff."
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
                    <x-ui.field label="Program *" name="program" x-model="f.program" readonly hint="Printed below your name on the front of the ID." />

                    <div>
                        <label for="sex" class="mb-1.5 block text-sm font-medium text-gray-700">Sex *</label>
                        <select id="sex" x-model="f.sex" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25">
                            <option value="">Select sex</option>
                            <option value="Female">Female</option>
                            <option value="Male">Male</option>
                        </select>
                        <p x-show="tried && !f.sex" x-cloak class="mt-1 text-xs text-red-600">Select your sex.</p>
                    </div>

                    <div>
                        <label for="blood_type" class="mb-1.5 block text-sm font-medium text-gray-700">Blood Type *</label>
                        <select id="blood_type" x-model="f.blood_type" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25">
                            <option value="">Select blood type</option>
                            @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'A', 'B', 'AB', 'O', 'Unknown'] as $bt)
                                <option value="{{ $bt }}">{{ $bt }}</option>
                            @endforeach
                        </select>
                        <p x-show="tried && !f.blood_type" x-cloak class="mt-1 text-xs text-red-600">Select your blood type.</p>
                    </div>

                    {{-- Cascading Philippine Address Dropdown (All Provinces -> Cities -> Barangays + House No.) --}}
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
                                <select id="barangay" x-model="f.barangay" :disabled="!f.city_code || loadingBarangays"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25 disabled:bg-gray-100">
                                    <option value="" x-text="loadingBarangays ? 'Loading barangays...' : 'Select barangay'"></option>
                                    <template x-for="b in barangays" :key="b">
                                        <option :value="b" x-text="b"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                        <div class="mt-3">
                            <x-ui.field label="House No. / Street / Subdivision *" name="street" x-model="f.street"
                                placeholder="e.g., Blk 4 Lot 12 Greenville Homes Subdivision"
                                hint="Combined with your Barangay, City/Municipality, and Province on the back of your ID." />
                        </div>
                        <p x-show="tried && !(f.province_name && f.city_name && f.barangay && f.street.trim())" x-cloak class="mt-2 text-xs text-red-600">
                            Complete Province, City/Municipality, Barangay, and House No./Street.
                        </p>
                    </div>
                </div>
            </x-ui.card>

            {{-- Section 2: Guardian Information (Separated as requested) --}}
            <x-ui.card title="Section 2 · Guardian / Emergency Contact Information" x-show="recordMatched" x-cloak>
                <p class="mb-4 text-xs text-gray-500">Printed inside the "In Case of Emergency Please Contact" box on the back of your ID.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field label="Name of Guardian *" name="guardian_name" x-model="f.guardian_name" placeholder="e.g., Dana Peliña"
                        error-when="tried && !f.guardian_name.trim()" error-text="Enter your guardian's full name." />
                    <x-ui.field label="Guardian Contact No. *" name="guardian_contact" x-model="f.guardian_contact" placeholder="e.g., 0908-253-4626"
                        error-when="tried && !f.guardian_contact.trim()" error-text="Enter your guardian's contact number." />
                </div>
            </x-ui.card>
        </div>

        {{-- Step 2: Requirements --}}
        <x-ui.card title="Step 2 · Requirements" x-show="step === 2" x-cloak>
            <div x-show="appType === 'new'" class="rounded-xl border border-cvsu-green/20 bg-cvsu-green-50 p-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-cvsu-green text-white">
                        <x-ui.icon name="check" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-cvsu-green-dark">No Proof of Enrollment Required</p>
                        <p class="mt-1 text-sm text-gray-700">As a verified CvSU student (`@cvsu.edu.ph` &amp; official student record matched), your eligibility for a New Student ID is automatic. Click <span class="font-semibold">Continue</span> to proceed to your 1x1 photo.</p>
                    </div>
                </div>
            </div>

            <div x-show="appType === 'lost'" x-cloak>
                <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                    <span class="font-semibold">Lost ID Replacement:</span> Upload a clear scan or photo of your notarized <span class="font-semibold">Affidavit of Loss</span> instead of Proof of Enrollment.
                </div>
                <div x-on:file-change="affidavit = $event.detail.name">
                    <x-ui.upload label="Affidavit of Loss *" name="affidavit" accept=".pdf,.jpg,.jpeg,.png" hint="PDF, JPG or PNG · up to 5 MB" />
                </div>
                <p x-show="tried && appType === 'lost' && !affidavit" x-cloak class="mt-2 text-xs text-red-600">Please upload your Affidavit of Loss to continue.</p>
            </div>
        </x-ui.card>

        {{-- Step 3: 1x1 Photo --}}
        <x-ui.card title="Step 3 · 1x1 photo" x-show="step === 3" x-cloak>
            <div x-on:photo-change="photo = $event.detail"><x-ui.photo-upload /></div>
            <p x-show="tried && !(photo && photo.ok)" x-cloak class="mt-3 text-xs text-red-600">Upload a photo that passes all instant checks to continue.</p>
        </x-ui.card>

        {{-- Step 4: E-signature (Upload OR Draw Pad, Instructions preserved) --}}
        <x-ui.card title="Step 4 · E-signature" x-show="step === 4" x-cloak>
            <div x-on:signature-change="signature = $event.detail"><x-ui.signature-upload name="signature" /></div>
            <p x-show="tried && !(signature && signature.ok)" x-cloak class="mt-3 text-xs text-red-600">Upload or draw a valid signature before continuing.</p>
        </x-ui.card>

        {{-- Step 5: Larger Claiming Calendar (60 AM / 60 PM + Blocked Weekends & Holidays) --}}
        <x-ui.card title="Step 5 · Claiming date and session (60 AM / 60 PM)" x-show="step === 5" x-cloak>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
                <div>
                    <h3 class="text-base font-semibold text-cvsu-ink" x-text="monthLabel()"></h3>
                    <p class="text-xs text-gray-500">Weekends, holidays, and dates less than 2 days ahead are blocked automatically.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" x-on:click="prevMonth()" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium hover:bg-gray-50">&larr; Prev</button>
                    <button type="button" x-on:click="nextMonth()" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium hover:bg-gray-50">Next &rarr;</button>
                </div>
            </div>

            {{-- Large Monthly Calendar Grid --}}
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

            {{-- AM / PM Session Picker --}}
            <div class="mt-6" x-show="claimingDate && availableBatches.length" x-cloak>
                <h3 class="text-sm font-semibold text-cvsu-ink">Choose your session for <span class="text-cvsu-green" x-text="claimingDate"></span></h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <template x-for="batch in availableBatches" :key="batch.id">
                        <button type="button" x-on:click="claimingBatch = batch.id"
                            x-bind:disabled="batch.remaining === 0"
                            x-bind:class="claimingBatch === batch.id ? 'border-2 border-cvsu-green bg-cvsu-green-50 ring-2 ring-cvsu-green/20' : 'border border-gray-200 bg-white hover:border-cvsu-green'"
                            class="rounded-xl p-4 text-left transition disabled:cursor-not-allowed disabled:opacity-50">
                            <div class="flex items-center justify-between">
                                <span class="text-base font-bold text-cvsu-ink" x-text="batch.label"></span>
                                <span class="rounded-full bg-cvsu-green-50 px-2.5 py-0.5 text-xs font-semibold text-cvsu-green" x-text="batch.remaining + ' / ' + batch.capacity + ' slots'"></span>
                            </div>
                            <p class="mt-1 text-sm text-gray-600" x-text="batch.time"></p>
                        </button>
                    </template>
                </div>
            </div>
            <p x-show="tried && step === 5 && !canNext()" x-cloak class="mt-3 text-sm text-red-600">Select an available date and AM/PM session.</p>
        </x-ui.card>

        {{-- Step 6: Review + Live Physical ID Preview --}}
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
                    <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Claiming schedule</dt><dd class="font-medium" x-text="claimingDate + ' · ' + selectedBatchLabel()"></dd></div>
                </dl>
                <label class="mt-5 flex items-start gap-2 rounded-lg bg-gray-50 p-3 text-sm text-gray-700">
                    <input type="checkbox" x-model="agree" class="mt-0.5 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green">
                    I confirm that all details and attachments are true and match what should appear on my physical CvSU ID.
                </label>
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

        <div class="mt-5 flex items-center justify-between gap-3">
            <div><x-ui.button variant="outline" x-show="step > 1" x-on:click="back()">Back</x-ui.button></div>
            <div class="flex gap-2">
                <x-ui.button x-show="step < 6" x-on:click="next()">Continue <x-ui.icon name="arrow-right" /></x-ui.button>
                <x-ui.button x-show="step === 6" x-cloak x-bind:disabled="!agree" x-on:click="$dispatch('open-modal', 'submit-application')">Submit application</x-ui.button>
            </div>
        </div>
    </form>

    <x-ui.confirm name="submit-application" title="Submit your application?" message="Once submitted, the registrar will start the verification. You can still fix things later if a correction is requested." confirm-label="Yes, submit" :href="url('/student/submitted')" />
</div>
</x-layouts.portal>
