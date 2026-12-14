<x-layouts.portal role="registrar" active="messages" title="Announcements">
    <x-ui.page-header title="Group announcements" subtitle="Filter active students, preview recipient count, and queue announcement delivery." :crumbs="[['Registrar workspace', route('registrar.overview')], ['Messages', route('registrar.messages.index')], ['Announcements', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="New announcement draft" x-data="{
            program: '', year_level: '', application_status: '', slot_date: '', batch: '',
            previewCount: null, sample: [],
            async preview() {
                const res = await fetch('{{ route('registrar.messages.announcements.preview') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ roles: ['student'], program: this.program, year_level: this.year_level, application_status: this.application_status, slot_date: this.slot_date, batch: this.batch })
                });
                const d = await res.json();
                this.previewCount = d.count;
                this.sample = d.sample || [];
            }
        }">
            <form method="POST" action="{{ route('registrar.messages.announcements.store') }}" class="space-y-3">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <input type="text" name="program" x-model="program" placeholder="Program (optional)" class="rounded-lg border border-gray-300 px-3 py-2 text-xs">
                    <input type="text" name="year_level" x-model="year_level" placeholder="Year level (optional)" class="rounded-lg border border-gray-300 px-3 py-2 text-xs">
                    <select name="application_status" x-model="application_status" class="rounded-lg border border-gray-300 px-3 py-2 text-xs">
                        <option value="">Any application status</option>
                        <option value="submitted">Submitted</option>
                        <option value="approved">Approved</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="missed">Missed</option>
                    </select>
                    <input type="date" name="slot_date" x-model="slot_date" class="rounded-lg border border-gray-300 px-3 py-2 text-xs">
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" x-on:click="preview()" class="rounded-lg border border-cvsu-green px-3 py-1.5 text-xs font-semibold text-cvsu-green hover:bg-cvsu-green-50">Preview recipient count</button>
                    <span x-show="previewCount !== null" x-cloak class="text-xs font-semibold text-cvsu-ink">
                        <span x-text="previewCount"></span> recipient(s)
                        <span class="font-normal text-gray-500" x-show="sample.length"> (<span x-text="sample.join(', ')"></span>)</span>
                    </span>
                </div>

                <x-ui.field label="Subject *" name="subject" maxlength="150" required />
                <textarea name="body" rows="4" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" placeholder="Announcement message (plain text)..."></textarea>
                <p class="text-xs text-gray-500">Do not send passwords or ID photos here. <a href="{{ route('legal.privacy') }}" target="_blank" class="text-cvsu-green underline">Privacy Policy</a></p>
                <x-ui.button type="submit">Create announcement draft</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card title="Announcement queue &amp; history">
            <div class="space-y-4">
                @forelse ($announcements as $ann)
                    <div class="rounded-xl border border-gray-200 p-3.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-cvsu-ink">{{ $ann->message?->thread?->subject }}</span>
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
