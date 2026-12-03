<x-layouts.portal role="student" active="application" title="ID application">
<div x-data="{
        step: 1, tried: false,
        recordMatched: false, lookupMessage: '', lookupError: '',
        records: [{
            student_number: '2024-10352', last_name: 'Santos', first_name: 'Juan Miguel',
            middle_name: 'Dela Cruz', birthdate: '2004-03-14', email: 'juanmiguel.santos@cvsu.edu.ph',
            college: 'College of Engineering and Information Technology', course: 'BS Information Technology', year: '3rd year'
        }],
        f: { student_number: '', last_name: '', first_name: '', middle_name: '', birthdate: '', contact: '', email: '', college: '', course: '', year: '', address: '' },
        cor: null, photo: null, signature: null, claimingDate: '', claimingBatch: '',
        minClaimingDate: window.claimingSchedule.getMinimumClaimingDate(), availableBatches: [], agree: false,
        findRecord() {
            this.lookupMessage = '';
            this.lookupError = '';
            const match = this.records.find((record) => record.student_number === this.f.student_number.trim());
            if (!match) {
                this.recordMatched = false;
                this.lookupError = 'Student number not found in the CvSU student record.';
                return;
            }
            Object.assign(this.f, match);
            this.recordMatched = true;
            this.lookupMessage = 'CvSU student record found. Your identity details have been filled automatically.';
        },
        resetLookup() {
            this.recordMatched = false;
            this.lookupMessage = '';
            this.lookupError = '';
        },
        canNext() {
            if (this.step === 1) { return this.recordMatched && !!(this.f.last_name && this.f.first_name && this.f.contact) }
            if (this.step === 2) { return !!this.cor }
            if (this.step === 3) { return !!(this.photo && this.photo.ok) }
            if (this.step === 4) { return !!(this.signature && this.signature.ok) }
            if (this.step === 5) {
                return !!(
                    this.claimingDate >= this.minClaimingDate &&
                    this.availableBatches.some((batch) => batch.id === this.claimingBatch && batch.remaining > 0)
                )
            }
            if (this.step === 6) { return !!this.agree }
            return true
        },
        selectedBatchLabel() {
            const batch = this.availableBatches.find((availableBatch) => availableBatch.id === this.claimingBatch)
            return batch ? `${batch.id} · ${batch.time}` : ''
        },
        next() { this.tried = true; if (this.canNext()) { this.step++; this.tried = false; window.scrollTo({ top: 0, behavior: 'smooth' }) } },
        back() { this.step--; this.tried = false }
    }">
    <x-ui.page-header title="Apply for your student ID" subtitle="Five short steps. Fields marked * are required."
        :crumbs="[['Dashboard', '/student/dashboard'], ['ID application', null]]">
        <x-slot:actions><x-ui.badge status="draft" label="Application type: New ID" /><span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-500" title="Not available yet">Replacement ID · coming soon</span></x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mb-6">
        <ol class="grid grid-cols-2 gap-3 text-center text-xs sm:grid-cols-3 lg:grid-cols-5" aria-label="Form steps">
            @foreach(['Personal information', 'Requirements', '1x1 photo', 'E-signature', 'Claiming date & batch'] as $i => $l)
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

    <form onsubmit="return false" class="max-w-3xl">
        {{-- Step 1 --}}
        <x-ui.card title="Step 1 · Personal information" x-show="step === 1">
            <div class="mb-5">
                <h3 class="mb-3 text-sm font-semibold text-cvsu-ink">Enter your student number</h3>
                <div class="grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                    <x-ui.field label="Student number *" name="student_number" x-model="f.student_number"
                        x-on:input="resetLookup()" placeholder="2024-10352"
                        hint="Enter your student number to find and match your CvSU record."
                        error-when="tried && !recordMatched" error-text="Find your CvSU record before continuing." />
                    <x-ui.button type="button" x-on:click="findRecord()" x-bind:disabled="!f.student_number.trim()">Find my CvSU record</x-ui.button>
                </div>
                <p x-show="lookupMessage" x-cloak class="mt-3 flex items-start gap-2 rounded-lg border border-cvsu-green/15 bg-cvsu-green-50 p-3 text-xs font-medium text-cvsu-green-dark">
                    <x-ui.icon name="check" class="h-4 w-4 shrink-0" /><span x-text="lookupMessage"></span>
                </p>
                <p x-show="lookupError" x-cloak role="alert" class="mt-3 text-xs font-medium text-red-700" x-text="lookupError"></p>
            </div>
            <div x-show="recordMatched" x-cloak class="grid gap-4 sm:grid-cols-2">
                <x-ui.field label="Date of birth *" name="birthdate" type="date" x-model="f.birthdate" readonly />
                <x-ui.field label="Last name *" name="last_name" x-model="f.last_name" readonly />
                <x-ui.field label="First name *" name="first_name" x-model="f.first_name" readonly />
                <x-ui.field label="Middle name" name="middle_name" x-model="f.middle_name" readonly />
                <x-ui.field label="Contact number *" name="contact" x-model="f.contact" placeholder="09XX XXX XXXX" hint="Used for SMS notices about your schedule." error-when="tried && !f.contact" />
                <div class="sm:col-span-2"><x-ui.field label="CvSU email address *" name="email" type="email" x-model="f.email" readonly hint="From your CvSU student record." /></div>
                <x-ui.select label="College *" name="college" x-model="f.college" :options="['College of Engineering and Information Technology', 'College of Arts and Sciences', 'College of Nursing']" disabled />
                <x-ui.select label="Course *" name="course" x-model="f.course" :options="['BS Information Technology', 'BS Computer Science', 'BS Nursing']" disabled />
                <x-ui.select label="Year level *" name="year" x-model="f.year" :options="['1st year', '2nd year', '3rd year', '4th year']" disabled />
                <x-ui.field label="Home address" name="address" x-model="f.address" placeholder="Barangay, Municipality, Province" />
            </div>
        </x-ui.card>

        {{-- Step 2 --}}
        <x-ui.card title="Step 2 · Requirements" x-show="step === 2" x-cloak>
            <div x-on:file-change="cor = $event.detail.name">
                <x-ui.upload label="Certificate of Registration (proof of enrollment) *" name="cor" accept=".pdf,.jpg,.jpeg,.png" hint="PDF, JPG or PNG · up to 5 MB" />
            </div>
            <p x-show="tried && !cor" x-cloak class="mt-2 text-xs text-red-600">Please upload your Certificate of Registration.</p>
        </x-ui.card>

        {{-- Step 3 --}}
        <x-ui.card title="Step 3 · 1x1 photo" x-show="step === 3" x-cloak>
            <div x-on:photo-change="photo = $event.detail"><x-ui.photo-upload /></div>
            <p x-show="tried && !(photo && photo.ok)" x-cloak class="mt-3 text-xs text-red-600">Upload a photo that passes all instant checks to continue.</p>
        </x-ui.card>

        {{-- Step 4 --}}
        <x-ui.card title="Step 4 · E-signature" x-show="step === 4" x-cloak>
            <div x-on:signature-change="signature = $event.detail"><x-ui.signature-upload name="signature" /></div>
            <p x-show="tried && !(signature && signature.ok)" x-cloak class="mt-3 text-xs text-red-600">Upload a valid signature image before continuing.</p>
        </x-ui.card>

        {{-- Step 5 --}}
        <x-ui.card title="Step 5 · Claiming date and batch" x-show="step === 5" x-cloak>
            <div>
                <x-ui.field label="Claiming date *" name="claiming_date" type="date" x-model="claimingDate"
                    x-bind:min="minClaimingDate" x-on:change="claimingBatch = ''; availableBatches = window.claimingSchedule.getClaimingBatchesForDate($event.target.value)" required />
                <p class="mt-1 text-xs text-gray-500">Choose a date at least two calendar days ahead.</p>
            </div>
            <div class="mt-5">
                <h3 class="text-sm font-semibold text-cvsu-ink">Available claiming batches</h3>
                <p x-show="!claimingDate" x-cloak class="mt-2 text-sm text-gray-500">Select a date to see its available batches.</p>
                <p x-show="claimingDate && claimingDate < minClaimingDate" x-cloak class="mt-2 text-sm text-gray-500">
                    Choose a date on or after <span class="font-medium" x-text="minClaimingDate"></span> to see available batches.
                </p>
                <div x-show="claimingDate && availableBatches.length" x-cloak class="mt-3 grid gap-3 sm:grid-cols-3">
                    <template x-for="batch in availableBatches" :key="batch.id">
                        <button type="button" x-on:click="claimingBatch = batch.id"
                            x-bind:disabled="batch.remaining === 0" x-bind:aria-pressed="claimingBatch === batch.id"
                            x-bind:aria-label="batch.id + ', ' + batch.time + ', ' + batch.remaining + ' seats remaining'"
                            x-bind:class="[
                                claimingBatch === batch.id ? 'border-cvsu-green bg-cvsu-green-50 ring-2 ring-cvsu-green/25' : 'border-gray-200 bg-white hover:border-cvsu-green',
                                batch.remaining === 0 ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'
                            ]"
                            class="rounded-xl border p-4 text-left transition focus:outline-none focus:ring-2 focus:ring-cvsu-green/40 disabled:cursor-not-allowed">
                            <span class="flex items-start justify-between gap-2">
                                <span>
                                    <span class="block text-base font-semibold text-cvsu-ink" x-text="batch.id"></span>
                                    <span class="mt-1 block text-sm text-gray-600" x-text="batch.time"></span>
                                </span>
                                <span x-show="batch.remaining === 0" x-cloak class="rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600">Full</span>
                            </span>
                            <span class="mt-4 block text-sm font-medium text-cvsu-green" x-text="batch.remaining + ' of ' + batch.capacity + ' seats left'"></span>
                        </button>
                    </template>
                </div>
                <p x-show="tried && step === 5 && !canNext()" x-cloak class="mt-3 text-sm text-red-600">Choose a date at least two days ahead and an available batch.</p>
                <p class="mt-3 text-xs text-gray-500">Demo availability only; seat counts are sample data and are not live.</p>
            </div>
            <div class="mt-5 rounded-lg bg-cvsu-green-50 p-4 text-sm">
                <p class="text-xs text-cvsu-muted">Selected claiming appointment</p>
                <p class="mt-1 font-semibold" x-text="claimingDate ? claimingDate + (selectedBatchLabel() ? ' · ' + selectedBatchLabel() : '') : 'Choose a date and batch to continue.'"></p>
                <p class="mt-1 text-cvsu-muted">Registrar's Office · ID Processing Desk</p>
            </div>
        </x-ui.card>

        {{-- Review --}}
        <x-ui.card title="Review and confirm" x-show="step === 6" x-cloak>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-gray-500">Student number</dt><dd class="font-medium" x-text="f.student_number"></dd></div>
                <div><dt class="text-xs text-gray-500">Full name</dt><dd class="font-medium" x-text="f.first_name + ' ' + f.middle_name + ' ' + f.last_name"></dd></div>
                <div><dt class="text-xs text-gray-500">Course · year level</dt><dd class="font-medium" x-text="f.course + ' · ' + f.year"></dd></div>
                <div><dt class="text-xs text-gray-500">College</dt><dd class="font-medium" x-text="f.college"></dd></div>
                <div><dt class="text-xs text-gray-500">Contact</dt><dd class="font-medium" x-text="f.contact || '—'"></dd></div>
                <div><dt class="text-xs text-gray-500">Email</dt><dd class="font-medium" x-text="f.email"></dd></div>
                <div><dt class="text-xs text-gray-500">Certificate of Registration</dt><dd class="font-medium" x-text="cor || 'Not uploaded'"></dd></div>
                <div><dt class="text-xs text-gray-500">1x1 photo</dt><dd class="flex items-center gap-2 font-medium"><template x-if="photo"><img :src="photo.croppedSrc || photo.src" alt="Square photo preview" class="h-10 w-10 rounded object-cover"></template><span x-text="photo ? photo.name + ' · 300 x 300 px' : 'Not uploaded'"></span></dd></div>
                <div>
                    <dt class="text-xs text-gray-500">E-signature</dt>
                    <dd class="mt-1 flex items-center gap-2 font-medium">
                        <template x-if="signature && signature.ok"><img :src="signature.src" alt="Uploaded handwritten signature" class="h-10 max-w-32 rounded border border-gray-200 bg-white object-contain p-1"></template>
                        <span x-text="signature && signature.ok ? signature.name : 'Not uploaded'"></span>
                    </dd>
                </div>
                <div><dt class="text-xs text-gray-500">Claiming date and batch</dt><dd class="font-medium" x-text="claimingDate + ' · ' + selectedBatchLabel()"></dd></div>
            </dl>
            <div class="mt-4 flex flex-wrap gap-4 text-sm"><button type="button" class="font-medium text-cvsu-green hover:underline" x-on:click="step = 1">Edit details</button><button type="button" class="font-medium text-cvsu-green hover:underline" x-on:click="step = 3">Replace photo</button><button type="button" class="font-medium text-cvsu-green hover:underline" x-on:click="step = 4">Replace signature</button></div>
            <label class="mt-5 flex items-start gap-2 rounded-lg bg-gray-50 p-3 text-sm text-gray-700">
                <input type="checkbox" x-model="agree" class="mt-0.5 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green">
                I confirm that the information and documents I submitted are true and correct.
            </label>
        </x-ui.card>

        <div class="mt-5 flex items-center justify-between gap-3">
            <div><x-ui.button variant="outline" x-show="step > 1" x-on:click="back()">Back</x-ui.button></div>
            <div class="flex gap-2">
                <x-ui.button variant="ghost" x-on:click="$dispatch('toast', { message: 'Prototype only · drafts are not saved yet.', type: 'info' })">Save draft</x-ui.button>
                <x-ui.button x-show="step < 6" x-on:click="next()">Continue <x-ui.icon name="arrow-right" /></x-ui.button>
                <x-ui.button x-show="step === 6" x-cloak x-bind:disabled="!agree" x-on:click="$dispatch('open-modal', 'submit-application')">Submit application</x-ui.button>
            </div>
        </div>
    </form>

    <x-ui.confirm name="submit-application" title="Submit your application?" message="Once submitted, the registrar will start the verification. You can still fix things later if a correction is requested." confirm-label="Yes, submit" :href="url('/student/submitted')" />
</div>
</x-layouts.portal>
