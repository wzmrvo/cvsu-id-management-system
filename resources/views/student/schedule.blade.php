@php $state = request('state', 'scheduled'); @endphp
<x-layouts.portal role="student" active="schedule" title="Claiming schedule">
<div x-data="{
        rescheduleOpen: false,
        calYear: 2026,
        calMonth: 12,
        selectedDate: '',
        selectedBatch: '',
        availableBatches: [],
        confirmedDate: 'December 9, 2026',
        confirmedBatch: 'AM Session · 8:00 AM – 12:00 PM',
        init() {
            const min = window.claimingSchedule.getMinimumClaimingDate();
            const parts = min.split('-').map(Number);
            if (parts.length === 3) {
                this.calYear = parts[0];
                this.calMonth = parts[1];
            }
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
        pickDate(cell) {
            if (!cell || cell.blocked) return;
            this.selectedDate = cell.iso;
            this.selectedBatch = '';
            this.availableBatches = window.claimingSchedule.getClaimingBatchesForDate(cell.iso);
        },
        confirmReschedule() {
            if (!this.selectedDate || !this.selectedBatch) return;
            const d = new Date(this.selectedDate + 'T00:00:00');
            this.confirmedDate = d.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
            const b = this.availableBatches.find(x => x.id === this.selectedBatch);
            if (b) this.confirmedBatch = b.label + ' · ' + b.time;
            this.rescheduleOpen = false;
            this.$dispatch('toast', { message: 'Schedule updated to ' + this.confirmedDate + ' (' + this.confirmedBatch + ').', type: 'success' });
        }
    }">
    <x-ui.page-header title="Your claiming appointment" subtitle="Bring your slip or reference number when you claim your ID." :crumbs="[['Dashboard', '/student/dashboard'], ['Claiming schedule', null]]">
        <x-slot:actions>
            <div class="flex items-center gap-1 text-xs">
                <span class="text-gray-400">Prototype view:</span>
                <a href="{{ url('/student/schedule') }}" @class(['rounded-full px-2.5 py-1 font-medium', 'bg-cvsu-green text-white' => $state === 'scheduled', 'bg-white text-gray-600 ring-1 ring-gray-200' => $state !== 'scheduled'])>Scheduled</a>
                <a href="{{ url('/student/schedule?state=missed') }}" @class(['rounded-full px-2.5 py-1 font-medium', 'bg-cvsu-green text-white' => $state === 'missed', 'bg-white text-gray-600 ring-1 ring-gray-200' => $state !== 'missed'])>Missed</a>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    @if($state === 'missed')
        <x-ui.alert variant="warning" class="mb-6" title="You missed your claiming schedule">Your previous QR code is no longer valid. Choose a new date and batch on the calendar below. Reschedules are limited.</x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
                <div class="flex-1 space-y-4">
                    <x-ui.badge :status="$state === 'missed' ? 'missed' : 'scheduled'" />
                    <div>
                        <p class="text-xl font-semibold tracking-tight text-cvsu-green @if($state === 'missed') line-through decoration-gray-400 text-gray-400 @endif" x-text="confirmedDate"></p>
                        <p class="text-sm text-gray-500" x-text="confirmedBatch"></p>
                    </div>
                    <div><p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Claiming reference</p><p class="font-mono text-lg font-semibold">CVSU-261124-042</p></div>
                    <div class="flex items-start gap-2 text-sm text-gray-600"><x-ui.icon name="pin" class="mt-0.5 h-4 w-4 text-cvsu-green" /><p>Registrar's Office · ID Processing Desk<br>Main Campus, Indang, Cavite</p></div>
                </div>
                <div @class(['mx-auto', 'opacity-30 grayscale' => $state === 'missed'])><x-ui.qr class="h-40 w-40" /></div>
            </div>
            <div class="mt-5 flex flex-wrap gap-3 border-t border-gray-100 pt-4">
                @if($state === 'scheduled')<x-ui.button x-data x-on:click="$dispatch('toast', { message: 'Prototype only · the PDF slip will be generated by the backend.', type: 'info' })"><x-ui.icon name="download" /> Download PDF slip</x-ui.button>@endif
                <x-ui.button variant="outline" x-on:click="rescheduleOpen = true"><x-ui.icon name="rotate" /> Reschedule</x-ui.button>
            </div>
        </x-ui.card>

        <x-ui.card title="Before you claim">
            <ul class="space-y-3 text-sm">
                @foreach(['Bring your claiming slip (PDF or printed)', 'Wear your CvSU uniform', 'Bring a valid ID for verification', 'Arrive within your AM/PM session', 'You will sign on the signature device at the desk'] as $item)
                    <li class="flex gap-3"><x-ui.icon name="check" class="mt-0.5 h-4 w-4 text-cvsu-green" />{{ $item }}</li>
                @endforeach
            </ul>
        </x-ui.card>
    </div>

    {{-- Reschedule Modal WITH Interactive Claiming Calendar --}}
    <div x-show="rescheduleOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" role="dialog" aria-modal="true">
        <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div>
                    <h2 class="text-lg font-semibold text-cvsu-ink">Choose a new claiming schedule</h2>
                    <p class="text-xs text-gray-500">Requires at least 1 full day space from today. 60 AM / 60 PM slots per day.</p>
                </div>
                <button type="button" x-on:click="rescheduleOpen = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700">&times;</button>
            </div>

            <div class="mt-4 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-cvsu-ink" x-text="monthLabel()"></h3>
                <div class="flex gap-2">
                    <button type="button" x-on:click="prevMonth()" class="rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium hover:bg-gray-50">&larr; Prev</button>
                    <button type="button" x-on:click="nextMonth()" class="rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium hover:bg-gray-50">Next &rarr;</button>
                </div>
            </div>

            <div class="mt-3 grid grid-cols-7 gap-1.5 text-center text-[11px] font-semibold uppercase text-gray-500">
                <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
            </div>
            <div class="mt-1.5 grid grid-cols-7 gap-1.5">
                <template x-for="(cell, idx) in calendarCells()" :key="idx">
                    <div class="min-h-16">
                        <template x-if="cell">
                            <button type="button" x-on:click="pickDate(cell)" :disabled="cell.blocked"
                                :class="selectedDate === cell.iso
                                    ? 'border-2 border-cvsu-green bg-cvsu-green-50 ring-2 ring-cvsu-green/25'
                                    : (cell.blocked ? 'border-gray-200 bg-gray-100 text-gray-400 cursor-not-allowed' : 'border-gray-200 bg-white hover:border-cvsu-green')"
                                class="flex h-full w-full flex-col justify-between rounded-lg border p-1.5 text-left transition">
                                <span class="text-xs font-bold" x-text="cell.day"></span>
                                <div class="text-[9px] leading-tight">
                                    <span x-show="cell.blocked" class="line-clamp-2 block font-medium text-red-600/80" x-text="cell.blockedReason"></span>
                                    <span x-show="!cell.blocked" class="block font-semibold text-cvsu-green" x-text="'AM ' + cell.amRemaining"></span>
                                    <span x-show="!cell.blocked" class="block font-semibold text-amber-700" x-text="'PM ' + cell.pmRemaining"></span>
                                </div>
                            </button>
                        </template>
                    </div>
                </template>
            </div>

            <div class="mt-4" x-show="selectedDate && availableBatches.length" x-cloak>
                <p class="text-xs font-semibold text-cvsu-ink">Select session for <span class="text-cvsu-green" x-text="selectedDate"></span>:</p>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <template x-for="batch in availableBatches" :key="batch.id">
                        <button type="button" x-on:click="selectedBatch = batch.id" :disabled="batch.remaining === 0"
                            :class="selectedBatch === batch.id ? 'border-2 border-cvsu-green bg-cvsu-green-50' : 'border border-gray-200 bg-white hover:border-cvsu-green'"
                            class="rounded-xl p-3 text-left transition">
                            <div class="flex items-center justify-between text-sm font-semibold">
                                <span x-text="batch.label"></span>
                                <span class="text-xs text-cvsu-green" x-text="batch.remaining + '/' + batch.capacity"></span>
                            </div>
                            <p class="text-xs text-gray-500" x-text="batch.time"></p>
                        </button>
                    </template>
                </div>
            </div>

            <div class="mt-5 flex justify-end gap-2 border-t border-gray-100 pt-4">
                <x-ui.button type="button" variant="outline" x-on:click="rescheduleOpen = false">Cancel</x-ui.button>
                <x-ui.button type="button" x-bind:disabled="!selectedDate || !selectedBatch" x-on:click="confirmReschedule()">Confirm reschedule</x-ui.button>
            </div>
        </div>
    </div>
</div>
</x-layouts.portal>
