<x-layouts.portal :role="$role" active="email" title="Compose in Gmail">
    <div
        class="mx-auto max-w-4xl space-y-5 pb-20 md:pb-6"
        x-data="{
            mode: 'student',
            search: '',
            dropdownOpen: false,
            results: [],
            loading: false,
            selectedId: '',
            selectedName: '',
            selectedEmail: '',
            selectedRole: '',
            selectedReferenceNo: '',
            typedEmail: '',
            recentRecipients: [],
            preset: 'custom',
            subject: '',
            body: '',
            gmailError: '',
            copyFeedback: '',
            allowedDomains: @js($allowedDomains),
            templates: [
                {
                    key: 'custom',
                    label: 'Blank formal correspondence',
                    subject: '',
                    body: ''
                },
                {
                    key: 'correction_needed',
                    label: 'Application Correction Notice',
                    subject: 'CvSU Student ID: Action Required on Your Application',
                    body: 'Dear {student_name},\n\nYour Cavite State University Student ID application requires a correction before verification can proceed. Kindly sign in to the CvSU Student ID Portal and update the requested submission details.\n\nReference Number: {reference_no}\n\nRespectfully yours,\nOffice of the University Registrar — Student ID Unit\nCavite State University'
                },
                {
                    key: 'ready_for_claiming',
                    label: 'Student ID Ready for Release',
                    subject: 'CvSU Student ID Ready for Claiming ({reference_no})',
                    body: 'Dear {student_name},\n\nPlease be informed that your Cavite State University Student ID card is printed and ready for release at the Registrar ID Processing Desk. Kindly present your claiming slip ({reference_no}) together with a valid school or government-issued ID.\n\nRespectfully yours,\nOffice of the University Registrar — Student ID Unit\nCavite State University'
                },
                {
                    key: 'missed_schedule',
                    label: 'Missed Claiming Schedule Advisory',
                    subject: 'CvSU Student ID: Reschedule Your Missed Claiming Slot',
                    body: 'Dear {student_name},\n\nOur records indicate that you were unable to claim your Student ID on your scheduled appointment ({reference_no}). Please access the CvSU Student ID Portal to select a new available claiming date.\n\nRespectfully yours,\nOffice of the University Registrar — Student ID Unit\nCavite State University'
                },
                {
                    key: 'claim_reminder',
                    label: 'Upcoming Claiming Appointment Reminder',
                    subject: 'Reminder: CvSU Student ID Claiming Schedule ({reference_no})',
                    body: 'Dear {student_name},\n\nThis is a formal reminder regarding your upcoming Cavite State University Student ID claiming appointment ({reference_no}). Please arrive during your assigned AM or PM session in prescribed university uniform.\n\nRespectfully yours,\nOffice of the University Registrar — Student ID Unit\nCavite State University'
                },
                {
                    key: 'records_mismatch',
                    label: 'Enrollment Record Verification Notice',
                    subject: 'CvSU Student ID: Enrollment Record Verification Needed',
                    body: 'Dear {student_name},\n\nWe observed a discrepancy between your ID portal submission and our official enrollment records. Kindly visit or message the Registrar Student ID Unit so we can complete your record verification.\n\nRespectfully yours,\nOffice of the University Registrar — Student ID Unit\nCavite State University'
                }
            ],
            init() {
                try {
                    const saved = localStorage.getItem('cvsu_gmail_recent_v1');
                    if (saved) {
                        const parsed = JSON.parse(saved);
                        if (Array.isArray(parsed)) this.recentRecipients = parsed.slice(0, 3);
                    }
                } catch (e) {}
                this.fetchUsers();
            },
            async fetchUsers() {
                this.loading = true;
                const roleParam = this.mode === 'registrar' ? '&role=registrar' : (this.mode === 'student' ? '&role=student' : '');
                try {
                    const res = await fetch('{{ route($role . '.email.users.search') }}?q=' + encodeURIComponent(this.search) + roleParam);
                    const data = await res.json();
                    this.results = data.users || [];
                } catch (e) {
                    this.results = [];
                } finally {
                    this.loading = false;
                }
            },
            switchMode(newMode) {
                this.mode = newMode;
                this.gmailError = '';
                if (newMode !== 'typed') {
                    this.dropdownOpen = false;
                    this.fetchUsers();
                } else {
                    this.dropdownOpen = false;
                }
            },
            selectUser(user) {
                this.selectedId = user.public_id || '';
                this.selectedName = user.name || '';
                this.selectedEmail = user.email || '';
                this.selectedRole = user.role || '';
                this.selectedReferenceNo = user.reference_no || '';
                this.dropdownOpen = false;
                this.gmailError = '';
                this.saveRecent(user.name, user.email);
                if (this.preset !== 'custom') {
                    this.applySelectedTemplate();
                }
            },
            selectRecent(rec) {
                this.selectedId = '';
                this.selectedName = rec.name || '';
                this.selectedEmail = rec.email || '';
                this.selectedRole = '';
                this.selectedReferenceNo = '';
                this.typedEmail = rec.email || '';
                this.dropdownOpen = false;
                this.gmailError = '';
                if (this.preset !== 'custom') {
                    this.applySelectedTemplate();
                }
            },
            clearUser() {
                this.selectedId = '';
                this.selectedName = '';
                this.selectedEmail = '';
                this.selectedRole = '';
                this.selectedReferenceNo = '';
                this.dropdownOpen = false;
            },
            saveRecent(name, email) {
                if (!email) return;
                const list = [{ name: name || email, email }].concat(this.recentRecipients.filter(r => r.email !== email)).slice(0, 3);
                this.recentRecipients = list;
                try { localStorage.setItem('cvsu_gmail_recent_v1', JSON.stringify(list)); } catch (e) {}
            },
            clearRecent() {
                this.recentRecipients = [];
                try { localStorage.removeItem('cvsu_gmail_recent_v1'); } catch (e) {}
            },
            applySelectedTemplate() {
                const tpl = this.templates.find(t => t.key === this.preset) || this.templates[0];
                if (!tpl || tpl.key === 'custom') {
                    return;
                }
                const name = this.selectedName || 'Recipient';
                const ref = this.selectedReferenceNo || 'N/A';
                this.subject = (tpl.subject || '').replaceAll('{student_name}', name).replaceAll('{reference_no}', ref);
                this.body = (tpl.body || '').replaceAll('{student_name}', name).replaceAll('{reference_no}', ref);
            },
            onTemplateChange() {
                if (this.preset === 'custom') {
                    return;
                }
                this.applySelectedTemplate();
            },
            clearDraft() {
                this.preset = 'custom';
                this.subject = '';
                this.body = '';
                this.gmailError = '';
                this.copyFeedback = '';
            },
            activeRecipientEmail() {
                return (this.selectedEmail || this.typedEmail || '').trim();
            },
            gmailHref() {
                const to = this.activeRecipientEmail();
                if (!to) return '#';
                return 'https://mail.google.com/mail/?view=cm&fs=1'
                    + '&to=' + encodeURIComponent(to)
                    + '&su=' + encodeURIComponent(this.subject || '')
                    + '&body=' + encodeURIComponent(this.body || '');
            },
            urlTooLong() {
                return this.gmailHref().length > 1800;
            },
            openInGmail(event) {
                const to = this.activeRecipientEmail();
                if (!to) {
                    event.preventDefault();
                    this.gmailError = 'Select a recipient or enter an allowed CvSU email address first.';
                    return;
                }
                if (!this.selectedEmail && this.typedEmail) {
                    const domain = (to.split('@').pop() || '').toLowerCase();
                    if (!this.allowedDomains.includes(domain)) {
                        event.preventDefault();
                        this.gmailError = 'Typed email must belong to an allowed domain (' + this.allowedDomains.join(', ') + ').';
                        return;
                    }
                }
                this.gmailError = '';
                try {
                    fetch('{{ route($role . '.email.log-open') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify({
                            recipient_public_id: this.selectedId || null,
                            typed_email: this.selectedEmail ? null : to,
                            preset: this.preset
                        })
                    });
                } catch (e) {}
            },
            async copyMessageText() {
                const text = 'To: ' + this.activeRecipientEmail() + '\nSubject: ' + (this.subject || '') + '\n\n' + (this.body || '');
                let ok = false;
                try {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        await navigator.clipboard.writeText(text);
                        ok = true;
                    }
                } catch (e) { ok = false; }
                if (!ok) {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.left = '-9999px';
                    document.body.appendChild(ta);
                    ta.select();
                    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
                    ta.remove();
                }
                this.copyFeedback = ok ? 'Copied email text.' : 'Copy unavailable; select text manually.';
            }
        }"
    >
        <x-ui.page-header
            title="Compose in Gmail"
            subtitle="Prepare formal Cavite State University correspondence and open it directly in Gmail."
            :crumbs="[[$isAdmin ? 'System administration' : 'Registrar workspace', url('/'.$role)], ['Official Correspondence', null]]"
        >
            <x-slot:actions>
                <x-ui.button variant="outline" size="sm" :href="url('/'.$role.'/messages')">In-app Messages &rarr;</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Institutional Letterhead Card --}}
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xs">
            {{-- Formal University Letterhead Header --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-cvsu-gold/70 bg-cvsu-green-dark px-5 py-4 text-white sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white p-1">
                        <x-ui.logo class="h-8 w-8" />
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-[11px] font-semibold uppercase tracking-widest text-cvsu-gold">Cavite State University</p>
                        <h2 class="truncate text-sm font-semibold text-white sm:text-base">
                            {{ $isAdmin ? 'System Administration — Official Correspondence' : 'Office of the University Registrar — Official Correspondence' }}
                        </h2>
                    </div>
                </div>
                <span class="rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 text-[11px] font-medium text-white/90">
                    External Gmail Dispatch
                </span>
            </div>

            {{-- Structured Header Rows --}}
            <div class="divide-y divide-gray-100">
                {{-- To Row --}}
                <div class="px-5 py-4 sm:px-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                        <span class="w-28 shrink-0 pt-2 text-xs font-semibold uppercase tracking-wide text-gray-500">To</span>
                        <div class="min-w-0 flex-1 space-y-2.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button" @click="switchMode('student')"
                                    :class="mode === 'student' ? 'bg-cvsu-green text-white' : 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                                    Students
                                </button>
                                @if ($isAdmin)
                                    <button type="button" @click="switchMode('registrar')"
                                        :class="mode === 'registrar' ? 'bg-cvsu-green text-white' : 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                                        Registrar Staff
                                    </button>
                                @endif
                                <button type="button" @click="switchMode('typed')"
                                    :class="mode === 'typed' ? 'bg-cvsu-green text-white' : 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                                    Direct Address
                                </button>
                            </div>

                            {{-- Selected Recipient Pill --}}
                            <template x-if="selectedEmail !== ''">
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-cvsu-green/35 bg-cvsu-green-50 px-3.5 py-2 text-xs font-medium text-cvsu-green-dark">
                                    <span class="min-w-0 break-all">
                                        <span class="font-semibold" x-text="selectedName || 'Recipient'"></span>
                                        <span class="text-cvsu-green-dark/80" x-text="' <' + selectedEmail + '>'"></span>
                                    </span>
                                    <button type="button" @click="clearUser()" class="rounded-md px-2 py-0.5 font-bold hover:bg-white/70" aria-label="Remove recipient">&times;</button>
                                </div>
                            </template>

                            {{-- Directory Search with Focus Dropdown --}}
                            <div x-show="mode !== 'typed' && selectedEmail === ''" x-on:click.outside="dropdownOpen = false" class="relative">
                                <input
                                    type="search"
                                    x-model="search"
                                    @focus="dropdownOpen = true; if (results.length === 0) fetchUsers();"
                                    @input.debounce.250ms="dropdownOpen = true; fetchUsers()"
                                    placeholder="Search directory by full name or @cvsu.edu.ph email..."
                                    aria-label="Search recipient directory"
                                    class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm text-cvsu-ink focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/20"
                                >
                                <div x-show="dropdownOpen" x-cloak
                                    class="absolute z-20 mt-1.5 max-h-60 w-full divide-y divide-gray-100 overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-lg">
                                    <template x-if="loading">
                                        <p class="px-3.5 py-3 text-xs text-gray-500">Searching university directory...</p>
                                    </template>
                                    <template x-if="!loading && results.length === 0">
                                        <p class="px-3.5 py-3 text-xs text-gray-500">No matching active accounts found.</p>
                                    </template>
                                    <template x-for="u in results" :key="u.public_id">
                                        <button type="button" @click="selectUser(u)" class="flex w-full items-center justify-between gap-3 px-3.5 py-2.5 text-left text-xs hover:bg-gray-50">
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-cvsu-ink" x-text="u.name"></p>
                                                <p class="truncate text-gray-500" x-text="u.email + ' · ' + u.program + ' · ' + u.status"></p>
                                            </div>
                                            <span class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-700" x-text="u.role"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            {{-- Typed Institutional Email Input --}}
                            <div x-show="mode === 'typed'" x-cloak class="space-y-1.5">
                                <input
                                    type="email"
                                    x-model="typedEmail"
                                    placeholder="name@cvsu.edu.ph"
                                    aria-label="Direct institutional email address"
                                    class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm text-cvsu-ink focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/20"
                                >
                                <p class="text-[11px] text-gray-500">
                                    Allowed institutional domains: <span class="font-mono font-medium text-gray-700" x-text="allowedDomains.join(', ')"></span>
                                </p>
                            </div>

                            {{-- Recent Recipients --}}
                            <div x-show="recentRecipients.length > 0 && selectedEmail === ''" x-cloak class="flex flex-wrap items-center gap-1.5 pt-0.5 text-[11px]">
                                <span class="text-gray-500">Recent:</span>
                                <template x-for="rec in recentRecipients" :key="rec.email">
                                    <button type="button" @click="selectRecent(rec)" class="rounded-full border border-gray-200 bg-gray-50 px-2.5 py-0.5 font-medium text-gray-700 hover:border-cvsu-green hover:text-cvsu-green" x-text="rec.name"></button>
                                </template>
                                <button type="button" @click="clearRecent()" class="ml-1 font-medium text-gray-400 hover:text-red-600 hover:underline">Clear</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Template Row --}}
                <div class="px-5 py-3.5 sm:px-6">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <label for="gmail-template" class="w-28 shrink-0 text-xs font-semibold uppercase tracking-wide text-gray-500">Template</label>
                        <div class="min-w-0 flex-1">
                            <select
                                id="gmail-template"
                                x-model="preset"
                                @change="onTemplateChange()"
                                class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm text-cvsu-ink focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/20"
                            >
                                <template x-for="tpl in templates" :key="tpl.key">
                                    <option :value="tpl.key" x-text="tpl.label"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Subject Row --}}
                <div class="px-5 py-3.5 sm:px-6">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <label for="gmail-subject" class="w-28 shrink-0 text-xs font-semibold uppercase tracking-wide text-gray-500">Subject</label>
                        <div class="min-w-0 flex-1">
                            <input
                                id="gmail-subject"
                                type="text"
                                x-model="subject"
                                placeholder="Enter formal subject line"
                                class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-cvsu-ink focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/20"
                            >
                        </div>
                    </div>
                </div>
            </div>

            {{-- Message Body --}}
            <div class="space-y-2.5 border-t border-gray-100 px-5 py-4 sm:px-6">
                <div class="flex items-center justify-between text-xs">
                    <label for="gmail-body" class="font-semibold uppercase tracking-wide text-gray-500">Correspondence Body</label>
                    <span class="tabular-nums text-gray-400" x-text="(body || '').length + ' chars'"></span>
                </div>
                <textarea
                    id="gmail-body"
                    rows="10"
                    x-model="body"
                    placeholder="Compose formal university correspondence..."
                    class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm leading-relaxed text-cvsu-ink focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/20"
                ></textarea>

                <p x-show="urlTooLong()" x-cloak class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                    Message is quite long for a Gmail URL. Consider shortening it or clicking Copy text.
                </p>
                <p x-show="gmailError" x-cloak role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700" x-text="gmailError"></p>
            </div>

            {{-- Formal Footer Action Bar --}}
            <div class="flex flex-col gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-[11px] leading-relaxed text-gray-500">
                    This opens your own Gmail. The text goes to Google and is not recorded by this system.
                </p>
                <div class="hidden flex-wrap items-center gap-2 md:flex">
                    <button type="button" @click="clearDraft()" class="inline-flex min-h-[44px] items-center justify-center rounded-xl px-3.5 text-xs font-semibold text-gray-600 hover:bg-gray-200/70">
                        Clear draft
                    </button>
                    <button type="button" @click="copyMessageText()" class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-4 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                        Copy text
                    </button>
                    <a
                        :href="gmailHref()"
                        target="_blank"
                        rel="noopener noreferrer"
                        @click="openInGmail($event)"
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-cvsu-green px-5 text-sm font-semibold text-white transition hover:bg-cvsu-green-dark"
                    >
                        <x-ui.icon name="mail" class="h-4 w-4" />
                        <span>Open in Gmail</span>
                    </a>
                </div>
            </div>
            <p x-show="copyFeedback" x-cloak class="border-t border-gray-100 bg-cvsu-green-50/50 px-6 py-2 text-right text-xs font-medium text-cvsu-green" x-text="copyFeedback"></p>
        </section>

        {{-- Mobile Sticky Bottom Action Bar --}}
        <div class="fixed inset-x-0 bottom-0 z-20 flex items-center gap-2 border-t border-gray-200 bg-white/95 p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur-xs md:hidden">
            <button type="button" @click="copyMessageText()" class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-3.5 text-xs font-semibold text-gray-700">
                Copy text
            </button>
            <a
                :href="gmailHref()"
                target="_blank"
                rel="noopener noreferrer"
                @click="openInGmail($event)"
                class="inline-flex min-h-[44px] flex-1 items-center justify-center gap-2 rounded-xl bg-cvsu-green px-4 text-sm font-semibold text-white"
            >
                <x-ui.icon name="mail" class="h-4 w-4" />
                <span>Open in Gmail</span>
            </a>
        </div>
    </div>
</x-layouts.portal>
