<x-layouts.portal :role="$role" active="email" title="Send Formal Email">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-cvsu-ink">Formal Email</h1>
                <p class="mt-1 text-sm text-cvsu-muted">
                    Send official emails directly to student or staff inboxes. Casual chats remain in <a href="/{{ $role }}/messages" class="font-medium text-cvsu-green hover:underline">Messages</a>.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-cvsu-line bg-white px-3 py-1 text-xs font-medium text-cvsu-ink">
                    <span class="h-2 w-2 rounded-full {{ $mailTransport === 'smtp' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    Mailer: {{ strtoupper($mailTransport) }}
                </span>
                @if ($role === 'admin')
                    <a href="{{ route('admin.notifications') }}" class="rounded-lg border border-cvsu-line bg-white px-3 py-1.5 text-xs font-medium text-cvsu-ink hover:bg-cvsu-bg">
                        Delivery log
                    </a>
                @endif
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                <p class="font-medium">Unable to send email:</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <form
                    method="POST"
                    action="{{ route($role . '.email.send') }}"
                    class="rounded-2xl border border-cvsu-line bg-white p-6 shadow-xs space-y-5"
                    x-data="{
                        search: '',
                        results: [],
                        loading: false,
                        selectedId: '{{ old('recipient_public_id', '') }}',
                        selectedLabel: '',
                        selectedEmail: '',
                        typedEmail: @js(old('typed_email', '')),
                        subject: @js(old('subject', '')),
                        body: @js(old('body', '')),
                        gmailError: '',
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
                        openInGmail() {
                            const to = (this.selectedEmail || this.typedEmail || '').trim();
                            if (!to) {
                                this.gmailError = 'Please select a recipient or enter an email address first.';
                                return;
                            }
                            this.gmailError = '';
                            const url = 'https://mail.google.com/mail/?view=cm&fs=1'
                                + '&to=' + encodeURIComponent(to)
                                + '&su=' + encodeURIComponent(this.subject || '')
                                + '&body=' + encodeURIComponent(this.body || '');
                            window.open(url, '_blank', 'noopener,noreferrer');
                        },
                        applyPreset(sub, msg) {
                            this.subject = sub;
                            this.body = msg;
                        }
                    }"
                    x-init="fetchUsers()"
                >
                    @csrf

                    <div>
                        <label class="block text-sm font-medium text-cvsu-ink">Recipient *</label>
                        <input type="hidden" name="recipient_public_id" x-model="selectedId">

                        <template x-if="selectedId !== ''">
                            <div class="mt-2 flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-sm text-emerald-950">
                                <span x-text="selectedLabel || 'Selected account (' + selectedId + ')'"></span>
                                <button type="button" @click="clearUser()" class="text-xs font-medium text-emerald-800 hover:underline">Change</button>
                            </div>
                        </template>

                        <div x-show="selectedId === ''" class="mt-2 space-y-2">
                            <input
                                type="search"
                                x-model="search"
                                @input.debounce.250ms="fetchUsers()"
                                placeholder="Search by name, @cvsu.edu.ph email, or student number..."
                                class="w-full rounded-xl border border-cvsu-line px-3.5 py-2.5 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/15"
                            >

                            <div class="max-h-48 overflow-y-auto rounded-xl border border-cvsu-line divide-y divide-cvsu-line/70" x-show="results.length > 0">
                                <template x-for="u in results" :key="u.public_id">
                                    <button
                                        type="button"
                                        @click="selectUser(u)"
                                        class="flex w-full items-center justify-between px-3.5 py-2 text-left text-sm hover:bg-cvsu-bg"
                                    >
                                        <div>
                                            <div class="font-medium text-cvsu-ink" x-text="u.name"></div>
                                            <div class="text-xs text-cvsu-muted" x-text="u.email + (u.student_number ? ' · ' + u.student_number : '')"></div>
                                        </div>
                                        <span class="rounded-full bg-cvsu-bg px-2 py-0.5 text-[11px] font-medium text-cvsu-ink" x-text="u.role"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        @if ($canTypeUnlisted)
                            <div class="mt-3" x-show="selectedId === ''">
                                <label for="typed_email" class="block text-xs font-medium text-cvsu-muted">Or type an unlisted CvSU email address (Admin only)</label>
                                <input
                                    id="typed_email"
                                    name="typed_email"
                                    type="email"
                                    x-model="typedEmail"
                                    placeholder="name@cvsu.edu.ph"
                                    class="mt-1 w-full rounded-xl border border-cvsu-line px-3.5 py-2 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/15"
                                >
                            </div>
                        @endif
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="subject" class="block text-sm font-medium text-cvsu-ink">Email Subject *</label>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    type="button"
                                    @click="applyPreset('Action Required: CvSU ID Application Update', 'Please sign in to the CvSU Student ID Portal to review the latest update on your ID application and complete any requested corrections.')"
                                    class="rounded-lg border border-cvsu-line bg-cvsu-bg px-2.5 py-1 text-[11px] font-medium text-cvsu-ink hover:border-cvsu-green"
                                >
                                    Preset: Action Required
                                </button>
                                <button
                                    type="button"
                                    @click="applyPreset('CvSU Student ID Ready for Claiming', 'Your Cavite State University Student ID card is ready. Please bring your claiming slip, valid ID, and wear your university uniform on your scheduled date.')"
                                    class="rounded-lg border border-cvsu-line bg-cvsu-bg px-2.5 py-1 text-[11px] font-medium text-cvsu-ink hover:border-cvsu-green"
                                >
                                    Preset: Ready for Claiming
                                </button>
                            </div>
                        </div>
                        <input
                            id="subject"
                            name="subject"
                            type="text"
                            required
                            maxlength="150"
                            x-model="subject"
                            placeholder="e.g., Official Notice: Student ID Claiming Schedule"
                            class="mt-1.5 w-full rounded-xl border border-cvsu-line px-3.5 py-2.5 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/15"
                        >
                    </div>

                    <div>
                        <label for="body" class="block text-sm font-medium text-cvsu-ink">Message Body *</label>
                        <textarea
                            id="body"
                            name="body"
                            rows="7"
                            required
                            maxlength="4000"
                            x-model="body"
                            placeholder="Write your formal email message here. Plain text only — it will be formatted inside the official CvSU email template."
                            class="mt-1.5 w-full rounded-xl border border-cvsu-line px-3.5 py-2.5 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/15"
                        ></textarea>
                    </div>

                    <p x-show="gmailError !== ''" x-text="gmailError" class="text-xs font-medium text-red-700"></p>

                    <div class="flex flex-wrap items-center justify-between gap-4 border-t border-cvsu-line pt-4">
                        <label class="inline-flex items-center gap-2 text-sm text-cvsu-ink">
                            <input type="checkbox" name="include_sign_in_button" value="1" checked class="h-4 w-4 rounded border-cvsu-line text-cvsu-green focus:ring-cvsu-green">
                            Include "Open CvSU ID Portal" button
                        </label>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="openInGmail()"
                                class="inline-flex items-center gap-2 rounded-xl border border-cvsu-green bg-white px-4 py-2.5 text-sm font-medium text-cvsu-green hover:bg-emerald-50"
                            >
                                Open in Gmail ↗
                            </button>
                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-cvsu-green px-5 py-2.5 text-sm font-medium text-white shadow-xs hover:bg-cvsu-green-dark">
                                Send via portal SMTP
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="rounded-2xl border border-cvsu-line bg-white p-5 shadow-xs">
                <h2 class="text-sm font-semibold text-cvsu-ink">Recent Formal Emails</h2>
                <p class="mt-0.5 text-xs text-cvsu-muted">Latest 15 direct formal emails dispatched from this module.</p>

                <div class="mt-4 space-y-3">
                    @forelse ($recentLogs as $log)
                        <div class="rounded-xl border border-cvsu-line/80 bg-cvsu-bg/40 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-xs font-medium text-cvsu-ink">
                                    {{ $log->user?->email ?? 'Unlisted CvSU email' }}
                                </span>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $log->status === 'sent' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ ucfirst($log->status) }}
                                </span>
                            </div>
                            <p class="mt-1 text-[11px] text-cvsu-muted">
                                {{ $log->created_at?->format('M d, Y · h:i A') }}
                            </p>
                            @if ($log->error)
                                <p class="mt-1 text-[11px] text-red-700">{{ $log->error }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-cvsu-muted">No formal emails have been sent yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.portal>
