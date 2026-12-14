@props(['slots', 'action'])
@php
    $slotData = $slots->map(fn ($s) => [
        'id' => $s->id,
        'slot_date' => $s->slot_date,
        'label' => $s->label,
        'starts_at' => substr((string) $s->starts_at, 0, 5),
        'ends_at' => substr((string) $s->ends_at, 0, 5),
        'capacity' => $s->capacity,
        'booked_count' => $s->booked_count,
        'is_open' => (bool) $s->is_open,
        'blocked_reason' => $s->blocked_reason,
    ])->values();
@endphp
<div x-data="{
        slots: @js($slotData),
        calYear: {{ now()->year }},
        calMonth: {{ now()->month }},
        modalOpen: false,
        selectedDate: '',
        mode: 'unavailable',
        reason: 'CvSU Special Event',
        customLabel: 'Special Session',
        customStart: '09:00',
        customEnd: '15:00',
        customCapacity: 60,
        monthLabel() {
            return new Date(this.calYear, this.calMonth - 1, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
        },
        prevMonth() {
            if (this.calMonth === 1) { this.calMonth = 12; this.calYear--; } else { this.calMonth--; }
        },
        nextMonth() {
            if (this.calMonth === 12) { this.calMonth = 1; this.calYear++; } else { this.calMonth++; }
        },
        slotsFor(iso) {
            return this.slots.filter(s => s.slot_date === iso);
        },
        cells() {
            const yr = Number(this.calYear);
            if (!Number.isInteger(yr) || yr < 2000 || yr > 2100) {
                return [];
            }
            const firstDow = new Date(yr, this.calMonth - 1, 1).getDay();
            const total = new Date(yr, this.calMonth, 0).getDate();
            const out = [];
            for (let i = 0; i < firstDow; i++) out.push(null);
            for (let d = 1; d <= total; d++) {
                const iso = `${yr}-${String(this.calMonth).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                const daySlots = this.slotsFor(iso);
                const openSlots = daySlots.filter(s => s.is_open);
                const am = daySlots.find(s => s.label === 'AM');
                const pm = daySlots.find(s => s.label === 'PM');
                const custom = daySlots.find(s => s.is_open && s.label !== 'AM' && s.label !== 'PM');
                let status = 'unconfigured';
                let summary = 'Not set';
                if (daySlots.length > 0) {
                    if (openSlots.length === 0) {
                        status = 'closed';
                        summary = daySlots[0].blocked_reason || 'Unavailable';
                    } else if (custom) {
                        status = 'custom';
                        summary = `${custom.label} (${custom.starts_at}–${custom.ends_at})`;
                    } else if (am?.is_open && pm?.is_open) {
                        status = 'all_day';
                        summary = `AM ${am.capacity - am.booked_count} · PM ${pm.capacity - pm.booked_count}`;
                    } else if (am?.is_open) {
                        status = 'am_only';
                        summary = `AM Only (${am.capacity - am.booked_count})`;
                    } else if (pm?.is_open) {
                        status = 'pm_only';
                        summary = `PM Only (${pm.capacity - pm.booked_count})`;
                    }
                }
                out.push({ day: d, iso, status, summary });
            }
            return out;
        },
        openEditor(cell) {
            if (!cell) return;
            this.selectedDate = cell.iso;
            if (cell.status === 'all_day') this.mode = 'all_day';
            else if (cell.status === 'am_only') this.mode = 'am_only';
            else if (cell.status === 'pm_only') this.mode = 'pm_only';
            else if (cell.status === 'custom') this.mode = 'custom';
            else this.mode = 'unavailable';

            const existingCustom = this.slotsFor(cell.iso).find(s => s.is_open && s.label !== 'AM' && s.label !== 'PM');
            if (existingCustom) {
                this.customLabel = existingCustom.label;
                this.customStart = existingCustom.starts_at;
                this.customEnd = existingCustom.ends_at;
                this.customCapacity = existingCustom.capacity;
            }
            const existingReason = this.slotsFor(cell.iso).find(s => s.blocked_reason);
            this.reason = existingReason?.blocked_reason || 'CvSU Special Event';
            this.modalOpen = true;
        }
    }">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
        <div class="flex flex-wrap items-center gap-2">
            <select x-model.number="calMonth" aria-label="Select month" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-semibold text-cvsu-ink focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25">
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
        <div class="flex items-center gap-2">
            <button type="button" x-on:click="prevMonth()" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">&larr; Prev</button>
            <button type="button" x-on:click="nextMonth()" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">Next &rarr;</button>
        </div>
    </div>

    <div class="mt-3 flex flex-wrap items-center gap-4 text-[11px] text-gray-600">
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-xs border border-cvsu-green/40 bg-cvsu-green-50"></span> All Day Open</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-xs border border-amber-300 bg-amber-50"></span> AM / PM Only / Custom</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-xs border border-red-300 bg-red-50"></span> Unavailable / Event</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-xs border border-gray-300 bg-gray-100"></span> Not Configured</span>
    </div>

    <div class="mt-4">
        <div class="grid grid-cols-7 gap-2 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
            <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
        </div>
        <div class="mt-2 grid grid-cols-7 gap-2">
            <template x-for="(cell, idx) in cells()" :key="idx">
                <div class="min-h-20 sm:min-h-24">
                    <template x-if="cell">
                        <button type="button" x-on:click="openEditor(cell)"
                            :class="{
                                'border-cvsu-green/30 bg-cvsu-green-50/50 text-cvsu-ink hover:border-cvsu-green': cell.status === 'all_day',
                                'border-amber-300 bg-amber-50/70 text-amber-950 hover:border-amber-500': cell.status === 'am_only' || cell.status === 'pm_only' || cell.status === 'custom',
                                'border-red-200 bg-red-50/90 text-red-800 hover:border-red-400': cell.status === 'closed',
                                'border-gray-200 bg-gray-50 text-gray-500 hover:border-cvsu-green': cell.status === 'unconfigured'
                            }"
                            class="cvsu-btn-hover flex h-full w-full flex-col items-start justify-between rounded-xl border p-2 text-left text-xs">
                            <span class="text-sm font-bold" x-text="cell.day"></span>
                            <span class="line-clamp-2 text-[10px] font-semibold leading-tight" x-text="cell.summary"></span>
                        </button>
                    </template>
                </div>
            </template>
        </div>
    </div>

    {{-- Modal: Edit Date Availability, Time Window & Reason Label --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
        <div class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h2 class="text-lg font-semibold text-cvsu-ink">Configure Claiming Date · <span class="text-cvsu-green" x-text="selectedDate"></span></h2>
                <button type="button" x-on:click="modalOpen = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100">&times;</button>
            </div>

            <form method="POST" action="{{ $action }}" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="slot_date" x-bind:value="selectedDate">

                <div>
                    <label for="cal-mode" class="mb-1.5 block text-sm font-medium text-gray-700">Time Availability *</label>
                    <select id="cal-mode" name="mode" x-model="mode" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-cvsu-green focus:outline-none">
                        <option value="all_day">All Day Open (AM &amp; PM)</option>
                        <option value="am_only">AM Only (08:00 – 12:00)</option>
                        <option value="pm_only">PM Only (13:00 – 17:00)</option>
                        <option value="custom">Custom Time Window</option>
                        <option value="unavailable">Unavailable / Closed All Day</option>
                    </select>
                </div>

                <div x-show="mode === 'custom'" x-cloak class="grid gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3 sm:grid-cols-2">
                    <x-ui.field label="Session Label" name="custom_label" x-model="customLabel" />
                    <x-ui.field label="Capacity" name="custom_capacity" type="number" x-model="customCapacity" />
                    <x-ui.field label="Start Time" name="custom_starts_at" type="time" x-model="customStart" />
                    <x-ui.field label="End Time" name="custom_ends_at" type="time" x-model="customEnd" />
                </div>

                <div x-show="mode !== 'all_day' && mode !== 'custom'" x-cloak>
                    <x-ui.field label="Reason / Event Label *" name="blocked_reason" x-model="reason" placeholder="e.g., CvSU Special Event, Class Suspension, Holiday" />
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach(['CvSU Special Event', 'Class Suspension', 'National Holiday', 'Emergency / Weather', 'System Maintenance'] as $preset)
                            <button type="button" x-on:click="reason = '{{ $preset }}'" class="rounded-full border border-gray-200 bg-gray-50 px-2.5 py-1 text-[11px] font-medium text-gray-700 hover:border-cvsu-green hover:text-cvsu-green">{{ $preset }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-gray-100 pt-4">
                    <x-ui.button type="button" variant="outline" x-on:click="modalOpen = false">Cancel</x-ui.button>
                    <x-ui.button type="submit" busy>Save date schedule</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
