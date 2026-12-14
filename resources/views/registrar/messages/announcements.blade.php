<x-layouts.portal role="registrar" active="messages" title="Announcements">
    <x-ui.page-header title="Group announcements" subtitle="Select an audience, preview recipient count, and send to portal + student CvSU emails." :crumbs="[['Registrar workspace', route('registrar.overview')], ['Messages', route('registrar.messages.index')], ['Announcements', null]]">
        <x-slot:actions>
            <x-ui.button variant="outline" size="sm" href="{{ route('registrar.messages.index') }}">← Back to Inbox</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="New announcement" x-data="{
            audience: 'all',
            program: '', application_status: '', slot_date: '',
            previewCount: null, sample: [],
            async preview() {
                const payload = {
                    roles: ['student'],
                    program: this.audience === 'program' ? this.program : '',
                    application_status: this.audience === 'status' ? this.application_status : '',
                    slot_date: this.audience === 'slot_date' ? this.slot_date : ''
                };
                const res = await fetch('{{ route('registrar.messages.announcements.preview') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify(payload)
                });
                const d = await res.json();
                this.previewCount = d.count;
                this.sample = d.sample || [];
            }
        }">
            <form method="POST" action="{{ route('registrar.messages.announcements.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="audience" class="mb-1.5 block text-sm font-medium text-gray-700">Audience</label>
                    <select id="audience" x-model="audience" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <option value="all">All active students</option>
                        <option value="status">Students by application status</option>
                        <option value="slot_date">Students by claiming date</option>
                        <option value="program">Students by program</option>
                    </select>
                </div>

                <div x-show="audience === 'program'" x-cloak>
                    <input type="text" name="program" x-model="program" placeholder="Enter program name (e.g. BSIT)" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div x-show="audience === 'status'" x-cloak>
                    <select name="application_status" x-model="application_status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <option value="">Choose application status...</option>
                        <option value="submitted">Submitted</option>
                        <option value="approved">Approved</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="missed">Missed</option>
                    </select>
                </div>
                <div x-show="audience === 'slot_date'" x-cloak>
                    <input type="date" name="slot_date" x-model="slot_date" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" x-on:click="preview()" class="rounded-lg border border-cvsu-green px-3 py-1.5 text-xs font-semibold text-cvsu-green hover:bg-cvsu-green-50">Preview recipient count</button>
                    <span x-show="previewCount !== null" x-cloak class="text-xs font-semibold text-cvsu-ink">
                        <span x-text="previewCount"></span> recipient(s)
                        <span class="font-normal text-gray-500" x-show="sample.length"> (<span x-text="sample.join(', ')"></span>)</span>
                    </span>
                </div>

                <x-ui.field label="Subject *" name="subject" maxlength="150" required />
                <div>
                    <label for="body" class="mb-1.5 block text-sm font-medium text-gray-700">Announcement message *</label>
                    <textarea id="body" name="body" rows="4" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" placeholder="Write a clear announcement (plain text)..."></textarea>
                </div>
                <p class="text-xs text-gray-500">Do not send passwords or ID photos here. <a href="{{ route('legal.privacy') }}" target="_blank" class="text-cvsu-green underline">Privacy Policy</a></p>
                <x-ui.button type="submit">Create announcement draft</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card title="Announcement queue &amp; history">
            <div class="space-y-4">
                @forelse ($announcements as $ann)
                    @php $annThread = $ann->message?->thread; @endphp
                    <div class="rounded-xl border border-gray-200 p-3.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            @if ($annThread)
                                <a href="{{ route('registrar.messages.show', $annThread) }}" class="font-semibold text-cvsu-green-dark hover:underline">{{ $annThread->subject }} →</a>
                            @else
                                <span class="font-semibold text-cvsu-ink">—</span>
                            @endif
                            <span class="rounded-full bg-gray-100 px-2 py-0.5 font-semibold">{{ $ann->status->value }}</span>
                        </div>
                        <p class="mt-1 text-gray-600">Recipients: {{ $ann->recipient_count_at_send }} · Sent: {{ $ann->sent_count }}</p>

                        @if ($ann->status->value === 'draft')
                            <form method="POST" action="{{ route('registrar.messages.announcements.confirm', $ann) }}" class="mt-3 space-y-2 border-t border-gray-100 pt-2">
                                @csrf
                                <label class="flex items-start gap-2">
                                    <input type="checkbox" name="contains_no_personal_data" value="1" class="mt-0.5 rounded border-gray-300 text-cvsu-green">
                                    <span>I confirm this announcement contains no personal data (include full text in email).</span>
                                </label>
                                @if ($ann->recipient_count_at_send > $threshold)
                                    <input type="text" name="confirm_word" placeholder="Type SEND to confirm (> {{ $threshold }} recipients)" class="w-full rounded border border-gray-300 px-2 py-1 text-xs" required>
                                @endif
                                <div class="flex gap-2">
                                    <x-ui.button type="submit" size="sm">Confirm &amp; send</x-ui.button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('registrar.messages.announcements.cancel', $ann) }}" class="mt-2">
                                @csrf
                                <button type="submit" class="text-xs text-red-700 hover:underline">Cancel draft</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-gray-500">No announcements yet.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $announcements->links() }}</div>
        </x-ui.card>
    </div>
</x-layouts.portal>
