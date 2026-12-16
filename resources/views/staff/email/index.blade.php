<x-layouts.portal :role="$role" active="email" title="Compose in Gmail">
    <div
        class="space-y-6 pb-20 md:pb-0"
        x-data="{
            step: 1,
            mode: 'student',
            search: '',
            results: [],
            loading: false,
            selectedId: '',
            selectedName: '',
            selectedEmail: '',
            selectedRole: '',
            selectedReferenceNo: '',
            typedEmail: '',
            moreOptions: false,
            recentRecipients: [],
            preset: 'custom',
            subject: '',
            body: '',
            gmailError: '',
            copyFeedback: '',
            allowedDomains: @js($allowedDomains),
            templates: [
                {
                    key: 'correction_needed',
                    label: 'Correction needed',
                    desc: 'Ask student to re-upload photo or signature.',
                    subject: 'CvSU Student ID: Action Required on Your Application',
                    body: 'Dear {student_name},\n\nYour CvSU Student ID application requires a correction before we can proceed with verification. Please sign in to the CvSU ID Portal and update the requested item.\n\nReference: {reference_no}\n\nThank you,\nOffice of the University Registrar — ID Unit'
                },
                {
                    key: 'ready_for_claiming',
                    label: 'ID ready for claiming',
                    desc: 'Notify student that their printed ID is ready.',
                    subject: 'CvSU Student ID Ready for Claiming ({reference_no})',
                    body: 'Dear {student_name},\n\nYour CvSU Student ID card is ready for claiming at the Registrar ID Processing Desk. Please bring your claiming slip ({reference_no}) and a valid school/government ID.\n\nThank you,\nOffice of the University Registrar — ID Unit'
                },
                {
                    key: 'missed_schedule',
                    label: 'Missed schedule',
                    desc: 'Guide student to reschedule a missed claiming slot.',
                    subject: 'CvSU Student ID: Reschedule Your Missed Claiming Slot',
                    body: 'Dear {student_name},\n\nYou missed your scheduled ID claiming slot ({reference_no}). Please open the CvSU ID Portal and select a new available claiming date.\n\nThank you,\nOffice of the University Registrar — ID Unit'
                },
                {
                    key: 'claim_reminder',
                    label: 'Claim reminder',
                    desc: 'Friendly reminder ahead of upcoming slot.',
                    subject: 'Reminder: CvSU Student ID Claiming Schedule ({reference_no})',
                    body: 'Dear {student_name},\n\nThis is a reminder of your upcoming CvSU Student ID claiming appointment ({reference_no}). Please arrive within your assigned AM/PM session.\n\nThank you,\nOffice of the University Registrar — ID Unit'
                },
                {
                    key: 'records_mismatch',
                    label: 'Records mismatch',
                    desc: 'Flag name or enrollment record discrepancy.',
                    subject: 'CvSU Student ID: Enrollment Record Verification Needed',
                    body: 'Dear {student_name},\n\nWe noticed a discrepancy between your ID portal details and our official enrollment records. Please visit or message the Registrar ID Unit so we can verify your record.\n\nThank you,\nOffice of the University Registrar — ID Unit'
                },
                {
                    key: 'custom',
                    label: 'Custom',
                    desc: 'Write a blank formal message from scratch.',
                    subject: '',
                    body: ''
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
                    this.fetchUsers();
                }
            },
            selectUser(user) {
                this.selectedId = user.public_id || '';
                this.selectedName = user.name || '';
                this.selectedEmail = user.email || '';
                this.selectedRole = user.role || '';
                this.selectedReferenceNo = user.reference_no || '';
                this.gmailError = '';
                this.saveRecent(user.name, user.email);
                if (this.step === 1) this.step = 2;
            },
            selectRecent(rec) {
                this.selectedId = '';
                this.selectedName = rec.name || '';
                this.selectedEmail = rec.email || '';
                this.selectedRole = '';
                this.selectedReferenceNo = '';
                this.typedEmail = rec.email || '';
                this.gmailError = '';
                if (this.step === 1) this.step = 2;
            },
            clearUser() {
                this.selectedId = '';
                this.selectedName = '';
                this.selectedEmail = '';
                this.selectedRole = '';
                this.selectedReferenceNo = '';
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
            applyTemplate(tpl) {
                this.preset = tpl.key;
                const name = this.selectedName || 'Student';
                const ref = this.selectedReferenceNo || 'N/A';
                this.subject = (tpl.subject || '').replaceAll('{student_name}', name).replaceAll('{reference_no}', ref);
                this.body = (tpl.body || '').replaceAll('{student_name}', name).replaceAll('{reference_no}', ref);
                this.step = 3;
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
        {{-- CvSU-Green Header Strip --}}
        <div class="rounded-2xl bg-cvsu-green px-5 py-4 text-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                        <x-ui.icon name="mail" class="h-5 w-5" />
                    </span>
                    <div>
                        <h1 class="text-lg font-semibold leading-tight">Compose in Gmail</h1>
                        <p class="text-xs text-white/80">Prepare a formal email and open it in your own Gmail.</p>
                    </div>
                </div>
                <a href="/{{ $role }}/messages" class="text-xs font-semibold text-cvsu-gold hover:underline">In-app Messages &rarr;</a>
            </div>

            {{-- 3-Step Indicator --}}
            <ol class="mt-4 grid grid-cols-3 gap-2 text-xs">
                <li @click="step = 1" class="cursor-pointer rounded-lg px-3 py-2 transition" :class="step === 1 ? 'bg-white text-cvsu-green-dark font-semibold' : 'bg-white/10 text-white/85'">
                    1. Who
                </li>
                <li @click="step = 2" class="cursor-pointer rounded-lg px-3 py-2 transition" :class="step === 2 ? 'bg-white text-cvsu-green-dark font-semibold' : 'bg-white/10 text-white/85'">
                    2. Topic
                </li>
                <li @click="step = 3" class="cursor-pointer rounded-lg px-3 py-2 transition" :class="step === 3 ? 'bg-white text-cvsu-green-dark font-semibold' : 'bg-white/10 text-white/85'">
                    3. Review
                </li>
            </ol>
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Left Column: 3-Step Guided Form --}}
            <div class="space-y-5 lg:col-span-7">
                {{-- Step 1: Who --}}
                <x-ui.card title="Step 1 · Who are you emailing?">
                    <div class="grid gap-2 @if($isAdmin) sm:grid-cols-3 @else sm:grid-cols-2 @endif">
                        <button type="button" @click="switchMode('student')" :class="mode === 'student' ? 'border-2 border-cvsu-green bg-cvsu-green-50 text-cvsu-green-dark' : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50'" class="min-h-[44px] rounded-xl px-3 py-2.5 text-left text-xs font-semibold transition">
                            Student
                        </button>
                        @if ($isAdmin)
                            <button type="button" @click="switchMode('registrar')" :class="mode === 'registrar' ? 'border-2 border-cvsu-green bg-cvsu-green-50 text-cvsu-green-dark' : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50'" class="min-h-[44px] rounded-xl px-3 py-2.5 text-left text-xs font-semibold transition">
                                Registrar
                            </button>
                        @endif
                        <button type="button" @click="switchMode('typed')" :class="mode === 'typed' ? 'border-2 border-cvsu-green bg-cvsu-green-50 text-cvsu-green-dark' : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50'" class="min-h-[44px] rounded-xl px-3 py-2.5 text-left text-xs font-semibold transition">
                            Type an email
                        </button>
                    </div>

                    {{-- Selected Chip --}}
                    <template x-if="selectedEmail !== ''">
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-cvsu-green/30 bg-cvsu-green-50 px-3.5 py-2.5 text-xs font-medium text-cvsu-green-dark">
                            <span class="min-w-0 break-all" x-text="(selectedName ? selectedName + ' · ' : '') + selectedEmail"></span>
                            <button type="button" @click="clearUser()" class="rounded-md px-2 py-1 font-bold hover:bg-white/60" aria-label="Remove recipient">✕</button>
                        </div>
                    </template>

                    {{-- Search Directory --}}
                    <div x-show="mode !== 'typed' && selectedEmail === ''" class="mt-4 space-y-2.5">
                        <input
                            type="search"
                            x-model="search"
                            @input.debounce.250ms="fetchUsers()"
                            placeholder="Search by name or email..."
                            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/20"
                        >
                        <div class="max-h-56 divide-y divide-gray-100 overflow-y-auto rounded-xl border border-gray-200">
                            <template x-if="loading">
                                <p class="p-3 text-xs text-gray-500">Searching...</p>
                            </template>
                            <template x-if="!loading && results.length === 0">
                                <p class="p-3 text-xs text-gray-500">No matching active accounts found.</p>
                            </template>
                            <template x-for="u in results" :key="u.public_id">
                                <button type="button" @click="selectUser(u)" class="flex w-full items-center justify-between gap-3 px-3.5 py-2.5 text-left text-xs hover:bg-gray-50">
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-gray-900" x-text="u.name"></p>
                                        <p class="truncate text-gray-500" x-text="u.program + ' · ' + u.status"></p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-700" x-text="u.role"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Typed Email / More Options --}}
                    <div x-show="mode === 'typed'" x-cloak class="mt-4 space-y-2">
                        <input
                            type="email"
                            x-model="typedEmail"
                            placeholder="name@cvsu.edu.ph"
                            class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/20"
                        >
                        <button type="button" @click="moreOptions = !moreOptions" class="text-xs font-medium text-cvsu-green hover:underline">
                            <span x-text="moreOptions ? 'Hide domain rules' : 'More options'"></span>
                        </button>
                        <p x-show="moreOptions" x-cloak class="text-xs text-gray-500">
                            Allowed domains: <span class="font-mono" x-text="allowedDomains.join(', ')"></span>
                        </p>
                    </div>

                    {{-- Recent 3 Recipients --}}
                    <div x-show="recentRecipients.length > 0" x-cloak class="mt-4 border-t border-gray-100 pt-3">
                        <div class="flex items-center justify-between text-xs text-gray-500">
                            <span>Recent recipients (this browser only)</span>
                            <button type="button" @click="clearRecent()" class="font-medium text-red-600 hover:underline">Clear</button>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <template x-for="rec in recentRecipients" :key="rec.email">
                                <button type="button" @click="selectRecent(rec)" class="rounded-full border border-gray-200 bg-gray-50 px-3 py-1 text-xs font-medium text-gray-700 hover:border-cvsu-green hover:text-cvsu-green" x-text="rec.name"></button>
                            </template>
                        </div>
                    </div>
                </x-ui.card>

                {{-- Step 2: Topic --}}
                <x-ui.card title="Step 2 · Choose a topic">
                    <div class="grid gap-2.5 sm:grid-cols-2">
                        <template x-for="tpl in templates" :key="tpl.key">
                            <button type="button" @click="applyTemplate(tpl)" :class="preset === tpl.key ? 'border-2 border-cvsu-green bg-cvsu-green-50' : 'border border-gray-200 bg-white hover:border-cvsu-green/60 hover:bg-gray-50'" class="rounded-xl p-3 text-left transition">
                                <p class="text-xs font-semibold text-gray-900" x-text="tpl.label"></p>
                                <p class="mt-0.5 text-[11px] text-gray-500" x-text="tpl.desc"></p>
                            </button>
                        </template>
                    </div>
                </x-ui.card>

                {{-- Step 3: Edit Subject & Body --}}
                <x-ui.card title="Step 3 · Edit &amp; send in Gmail">
                    <div class="space-y-3">
                        <div>
                            <label for="gmail-subject" class="mb-1 block text-xs font-medium text-gray-700">Subject</label>
                            <input id="gmail-subject" type="text" x-model="subject" placeholder="Email subject" class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/20">
                        </div>
                        <div>
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <label for="gmail-body" class="font-medium text-gray-700">Message</label>
                                <span class="text-gray-500" x-text="(body || '').length + ' chars'"></span>
                            </div>
                            <textarea id="gmail-body" rows="6" x-model="body" placeholder="Write your message..." class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/20"></textarea>
                        </div>
                        <p x-show="urlTooLong()" x-cloak class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            Message is quite long for a Gmail link. Consider shortening it or using Copy text.
                        </p>
                        <p x-show="gmailError" x-cloak role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700" x-text="gmailError"></p>
                    </div>
                </x-ui.card>
            </div>

            {{-- Right Column: Email-Styled Live Preview --}}
            <div class="space-y-4 lg:col-span-5">
                <x-ui.card title="Live email preview" class="lg:sticky lg:top-20">
                    <div class="space-y-3 rounded-xl border border-gray-200 bg-gray-50 p-4 text-xs">
                        <div class="border-b border-gray-200 pb-2">
                            <span class="text-gray-500">To:</span>
                            <span class="font-medium text-gray-900 break-all" x-text="activeRecipientEmail() || 'No recipient selected'"></span>
                        </div>
                        <div class="border-b border-gray-200 pb-2">
                            <span class="text-gray-500">Subject:</span>
                            <span class="font-semibold text-gray-900" x-text="subject || '(No subject)'"></span>
                        </div>
                        <pre class="min-h-[120px] whitespace-pre-wrap font-sans leading-relaxed text-gray-700" x-text="body || 'Your message preview appears here.'"></pre>
                    </div>

                    <div class="mt-4 hidden flex-col gap-2 md:flex">
                        <a
                            :href="gmailHref()"
                            target="_blank"
                            rel="noopener noreferrer"
                            @click="openInGmail($event)"
                            class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl bg-cvsu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-cvsu-green-dark"
                        >
                            Open in Gmail
                        </a>
                        <button type="button" @click="copyMessageText()" class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                            Copy text
                        </button>
                        <p x-show="copyFeedback" x-cloak class="text-center text-xs font-medium text-cvsu-green" x-text="copyFeedback"></p>
                    </div>

                    <p class="mt-3 text-[11px] leading-relaxed text-gray-500">
                        This opens your own Gmail. The text goes to Google and is not recorded by this system.
                    </p>
                </x-ui.card>
            </div>
        </div>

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
                class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-xl bg-cvsu-green px-4 text-sm font-semibold text-white"
            >
                Open in Gmail
            </a>
        </div>
    </div>
</x-layouts.portal>
