<x-layouts.portal :role="$role" active="email" title="Compose in Gmail">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-cvsu-ink">Compose in Gmail</h1>
                <p class="mt-1 text-sm text-cvsu-muted">
                    Draft a formal email and open it directly in your own Gmail. Casual chats remain in <a href="/{{ $role }}/messages" class="font-medium text-cvsu-green hover:underline">Messages</a>.
                </p>
            </div>
        </div>

        <div class="max-w-3xl">
            <div
                class="space-y-5 rounded-2xl border border-cvsu-line bg-white p-5 shadow-xs sm:p-6"
                x-data="{
                    search: '',
                    results: [],
                    loading: false,
                    selectedId: '',
                    selectedLabel: '',
                    selectedEmail: '',
                    typedEmail: '',
                    preset: 'custom',
                    subject: '',
                    body: '',
                    truncated: false,
                    gmailError: '',
                    allowedDomains: @js($allowedDomains),
                    async fetchUsers() {
                        this.loading = true;
                        try {
                            const res = await fetch('{{ route($role . '.email.users.search') }}?q=' + encodeURIComponent(this.search));
                            const data = await res.json();
                            this.results = data.users || [];
                        } catch (e) {
                            this.results = [];
                        } finally {
                            this.loading = false;
                        }
                    },
                    selectUser(user) {
                        this.selectedId = user.public_id;
                        this.selectedLabel = user.name + ' (' + user.email + ' · ' + user.role + ')';
                        this.selectedEmail = user.email;
                        this.gmailError = '';
                        this.results = [];
                    },
                    clearUser() {
                        this.selectedId = '';
                        this.selectedLabel = '';
                        this.selectedEmail = '';
                    },
                    applyPreset(key, sub, msg) {
                        this.preset = key;
                        this.subject = sub;
                        this.body = msg;
                    },
                    gmailHref() {
                        const to = (this.selectedEmail || this.typedEmail || '').trim();
                        if (!to) return '#';
                        const maxBodyLen = 1200;
                        let bodyText = this.body || '';
                        if (bodyText.length > maxBodyLen) {
                            bodyText = bodyText.slice(0, maxBodyLen) + '\n\n[Message truncated — paste remaining text in Gmail]';
                            this.truncated = true;
                        } else {
                            this.truncated = false;
                        }
                        return 'https://mail.google.com/mail/?view=cm&fs=1'
                            + '&to=' + encodeURIComponent(to)
                            + '&su=' + encodeURIComponent(this.subject || '')
                            + '&body=' + encodeURIComponent(bodyText);
                    },
                    openInGmail(event) {
                        const to = (this.selectedEmail || this.typedEmail || '').trim();
                        if (!to) {
                            event.preventDefault();
                            this.gmailError = 'Please select a recipient or enter a valid CvSU email address first.';
                            return;
                        }
                        if (!this.selectedEmail && this.typedEmail) {
                            const domain = to.split('@').pop().toLowerCase();
                            if (!this.allowedDomains.includes(domain)) {
                                event.preventDefault();
                                this.gmailError = 'Typed email must belong to an allowed CvSU domain (' + this.allowedDomains.join(', ') + ').';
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
                    }
                }"
                x-init="fetchUsers()"
            >
                <div>
                    <label class="block text-sm font-medium text-cvsu-ink">Recipient *</label>

                    <template x-if="selectedId !== ''">
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-sm text-emerald-950">
                            <span class="min-w-0 break-all" x-text="selectedLabel"></span>
                            <button type="button" @click="clearUser()" class="text-xs font-medium text-emerald-800 hover:underline">Change</button>
                        </div>
                    </template>

                    <div x-show="selectedId === ''" class="mt-2 space-y-2">
                        <input
                            type="search"
                            x-model="search"
                            @input.debounce.250ms="fetchUsers()"
                            placeholder="Search by name, @cvsu.edu.ph email, or student number..."
                            class="min-h-[44px] w-full rounded-xl border border-cvsu-line px-3.5 py-2.5 text-base focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/15 sm:text-sm"
                        >

                        <div class="max-h-48 overflow-y-auto rounded-xl border border-cvsu-line divide-y divide-cvsu-line/70" x-show="results.length > 0">
                            <template x-for="u in results" :key="u.public_id">
                                <button
                                    type="button"
                                    @click="selectUser(u)"
                                    class="flex min-h-[44px] w-full items-center justify-between gap-2 px-3.5 py-2 text-left text-sm hover:bg-cvsu-bg"
                                >
                                    <div class="min-w-0">
                                        <div class="truncate font-medium text-cvsu-ink" x-text="u.name"></div>
                                        <div class="truncate text-xs text-cvsu-muted" x-text="u.email + (u.student_number ? ' · ' + u.student_number : '')"></div>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-cvsu-bg px-2 py-0.5 text-[11px] font-medium text-cvsu-ink" x-text="u.role"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    @if ($canTypeUnlisted)
                        <div class="mt-3" x-show="selectedId === ''">
                            <label for="typed_email" class="block text-xs font-medium text-cvsu-muted">Or type an unlisted CvSU email address (Admin only)</label>
                            <input
                                id="typed_email"
                                type="email"
                                x-model="typedEmail"
                                placeholder="name@cvsu.edu.ph"
                                class="mt-1 min-h-[44px] w-full rounded-xl border border-cvsu-line px-3.5 py-2 text-base focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/15 sm:text-sm"
                            >
                        </div>
                    @endif
                </div>

                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="subject" class="block text-sm font-medium text-cvsu-ink">Email Subject</label>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                type="button"
                                @click="applyPreset('action_required', 'Action Required: CvSU ID Application Update', 'Please sign in to the CvSU Student ID Portal to review the latest update on your ID application and complete any requested corrections.')"
                                class="rounded-lg border border-cvsu-line bg-cvsu-bg px-2.5 py-1 text-[11px] font-medium text-cvsu-ink hover:border-cvsu-green"
                            >
                                Preset: Action Required
                            </button>
                            <button
                                type="button"
                                @click="applyPreset('ready_for_claiming', 'CvSU Student ID Ready for Claiming', 'Your Cavite State University Student ID card is ready. Please bring your claiming slip, valid ID, and wear your university uniform on your scheduled date.')"
                                class="rounded-lg border border-cvsu-line bg-cvsu-bg px-2.5 py-1 text-[11px] font-medium text-cvsu-ink hover:border-cvsu-green"
                            >
                                Preset: Ready for Claiming
                            </button>
                        </div>
                    </div>
                    <input
                        id="subject"
                        type="text"
                        maxlength="150"
                        x-model="subject"
                        placeholder="e.g., Official Notice: Student ID Claiming Schedule"
                        class="mt-1.5 min-h-[44px] w-full rounded-xl border border-cvsu-line px-3.5 py-2.5 text-base focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/15 sm:text-sm"
                    >
                </div>

                <div>
                    <label for="body" class="block text-sm font-medium text-cvsu-ink">Message Body</label>
                    <textarea
                        id="body"
                        rows="6"
                        maxlength="4000"
                        x-model="body"
                        placeholder="Write your formal message here..."
                        class="mt-1.5 w-full rounded-xl border border-cvsu-line px-3.5 py-2.5 text-base focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/15 sm:text-sm"
                    ></textarea>
                    <p x-show="truncated" x-cloak class="mt-1 text-xs text-amber-700">Long messages are truncated to fit Gmail's URL length limit; you can finish typing inside Gmail.</p>
                </div>

                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                    This opens your own Gmail. The text goes to Google and is not recorded by this system. Do not include passwords, ID photos, or personal data.
                </div>

                <p x-show="gmailError !== ''" x-text="gmailError" class="text-xs font-medium text-red-700"></p>

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-cvsu-line pt-4">
                    <a
                        x-bind:href="gmailHref()"
                        target="_blank"
                        rel="noopener noreferrer"
                        @click="openInGmail($event)"
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-cvsu-green px-5 py-2.5 text-sm font-medium text-white shadow-xs hover:bg-cvsu-green-dark"
                    >
                        Open in Gmail ↗
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-layouts.portal>
