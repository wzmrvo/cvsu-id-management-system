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
        selectedDates: [],
        lastClickedIso: null,
        modalOpen: false,
        modalIntent: 'enable',
        mode: 'all_day',
        reason: 'CvSU Special Event',
        customLabel: 'Special Session',
        customStart: '09:00',
        customEnd: '15:00',
        customCapacity: 60,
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
                const dow = new Date(yr, this.calMonth - 1, d).getDay();
                const daySlots = this.slotsFor(iso);
                const openSlots = daySlots.filter(s => s.is_open);
                const totalBooked = daySlots.reduce((sum, s) => sum + Number(s.booked_count || 0), 0);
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
                out.push({ day: d, iso, dow, status, summary, totalBooked });
            }
            return out;
        },
        isSelected(iso) {
            return this.selectedDates.includes(iso);
        },
        mergeSelection(isos) {
            const set = new Set(this.selectedDates);
            isos.forEach(d => {
                if (set.size < 62) {
                    set.add(d);
                }
            });
            this.selectedDates = Array.from(set).sort();
        },
        toggleDate(cell, event) {
            if (!cell) return;
            if (event && event.shiftKey && this.lastClickedIso) {
                const ordered = this.cells().filter(Boolean).map(c => c.iso);
                const startIdx = ordered.indexOf(this.lastClickedIso);
                const endIdx = ordered.indexOf(cell.iso);
                if (startIdx !== -1 && endIdx !== -1) {
                    const [from, to] = startIdx <= endIdx ? [startIdx, endIdx] : [endIdx, startIdx];
                    this.mergeSelection(ordered.slice(from, to + 1));
                    this.lastClickedIso = cell.iso;
                    return;
                }
            }
            if (this.isSelected(cell.iso)) {
                this.selectedDates = this.selectedDates.filter(d => d !== cell.iso);
            } else if (this.selectedDates.length < 62) {
                this.selectedDates = [...this.selectedDates, cell.iso].sort();
            }
            this.lastClickedIso = cell.iso;
        },
        selectUnsetWeekdays() {
            const matches = this.cells()
                .filter(c => c && c.dow >= 1 && c.dow <= 5 && c.status === 'unconfigured')
                .map(c => c.iso);
            this.mergeSelection(matches);
        },
        selectAllWeekdays() {
            const matches = this.cells()
                .filter(c => c && c.dow >= 1 && c.dow <= 5)
                .map(c => c.iso);
            this.mergeSelection(matches);
        },
        selectOpenDates() {
            const matches = this.cells()
                .filter(c => c && ['all_day', 'am_only', 'pm_only', 'custom'].includes(c.status))
                .map(c => c.iso);
            this.mergeSelection(matches);
        },
        clearSelection() {
            this.selectedDates = [];
            this.lastClickedIso = null;
        },
        openSingleEditor(cell) {
            if (!cell) return;
            this.selectedDates = [cell.iso];
            this.lastClickedIso = cell.iso;
            if (cell.status === 'all_day') this.mode = 'all_day';
            else if (cell.status === 'am_only') this.mode = 'am_only';
            else if (cell.status === 'pm_only') this.mode = 'pm_only';
            else if (cell.status === 'custom') this.mode = 'custom';
            else if (cell.status === 'closed') this.mode = 'unavailable';
            else this.mode = 'all_day';

            this.modalIntent = this.mode === 'unavailable' ? 'disable' : 'enable';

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
        },
        openBulkModal(intent) {
            if (this.selectedDates.length === 0) return;
            if (this.selectedDates.length === 1) {
                const cell = this.cells().find(c => c && c.iso === this.selectedDates[0]);
                if (cell && intent === 'enable') {
                    this.openSingleEditor(cell);
                    return;
                }
            }
            this.modalIntent = intent;
            if (intent === 'disable') {
                this.mode = 'unavailable';
            } else if (this.mode === 'unavailable') {
                this.mode = 'all_day';
            }
            this.modalOpen = true;
        },
        totalSelectedBooked() {
            return this.selectedDates.reduce((sum, iso) => {
                const dayBooked = this.slotsFor(iso).reduce((s, slot) => s + Number(slot.booked_count || 0), 0);
                return sum + dayBooked;
            }, 0);
        },
        modalTitle() {
            if (this.selectedDates.length === 1) {
                return `Configure Claiming Date · ${this.selectedDates[0]}`;
            }
            return this.mode === 'unavailable'
                ? `Disable ${this.selectedDates.length} Selected Dates`
                : `Enable ${this.selectedDates.length} Selected Dates`;
        },
        submitLabel() {
            if (this.selectedDates.length === 1) {
                return 'Save Date Schedule';
            }
            return this.mode === 'unavailable'
                ? `Disable ${this.selectedDates.length} Dates`
                : `Enable ${this.selectedDates.length} Dates`;
        }
    }"
    x-on:keydown.escape.window="modalOpen = false"
>
    {{-- Month/Year Navigation --}}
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

    {{-- Quick Selection Toolbar --}}
    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-gray-200/80 bg-gray-50/70 px-3 py-2.5">
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="mr-1 text-[11px] font-semibold uppercase tracking-wide text-gray-500">Quick select:</span>
            <button type="button" x-on:click="selectUnsetWeekdays()"
                class="rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-semibold text-cvsu-ink transition hover:border-cvsu-green hover:text-cvsu-green">
                Select unset weekdays
            </button>
            <button type="button" x-on:click="selectAllWeekdays()"
                class="rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-semibold text-cvsu-ink transition hover:border-cvsu-green hover:text-cvsu-green">
                Select all weekdays
            </button>
            <button type="button" x-on:click="selectOpenDates()"
                class="rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-semibold text-cvsu-ink transition hover:border-cvsu-green hover:text-cvsu-green">
                Select open dates
            </button>
            <button type="button" x-show="selectedDates.length > 0" x-cloak x-on:click="clearSelection()"
                class="rounded-lg px-2.5 py-1 text-xs font-semibold text-gray-600 hover:bg-gray-200/60 hover:text-gray-900">
                Clear selection
            </button>
        </div>
        <p class="text-[11px] text-gray-500">Click dates to select · Shift+click for a range · Double-click to edit one date</p>
    </div>

    {{-- Contextual Action Bar when Dates Are Selected --}}
    <div x-show="selectedDates.length > 0" x-cloak
        class="mt-3 flex flex-col gap-3 rounded-xl border border-cvsu-green/35 bg-cvsu-green-50/75 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0 space-y-1">
            <p class="text-xs font-bold text-cvsu-green-dark">
                <span x-text="selectedDates.length"></span> date(s) selected
            </p>
            <p class="truncate text-[11px] text-cvsu-ink/80">
                <span x-text="selectedDates.slice(0, 4).join(', ')"></span>
                <span x-show="selectedDates.length > 4" x-text="' +' + (selectedDates.length - 4) + ' more'"></span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button type="button" size="sm" variant="primary" x-on:click="openBulkModal('enable')">
                Enable Selected
            </x-ui.button>
            <x-ui.button type="button" size="sm" variant="danger-outline" x-on:click="openBulkModal('disable')">
                Disable Selected
            </x-ui.button>
            <x-ui.button type="button" size="sm" variant="ghost" x-on:click="clearSelection()">
                Clear
            </x-ui.button>
        </div>
    </div>

    <div class="mt-3 flex flex-wrap items-center gap-4 text-[11px] text-gray-600">
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-xs border border-cvsu-green/40 bg-cvsu-green-50"></span> All Day Open</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-xs border border-amber-300 bg-amber-50"></span> AM / PM Only / Custom</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-xs border border-red-300 bg-red-50"></span> Unavailable / Event</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-xs border border-gray-300 bg-gray-100"></span> Not Configured</span>
    </div>

    <div class="mt-4">
        <div class="grid grid-cols-7 gap-1.5 text-center text-xs font-semibold uppercase tracking-wider text-gray-500 sm:gap-2">
            <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
        </div>
        <div class="mt-2 grid grid-cols-7 gap-1.5 sm:gap-2">
            <template x-for="(cell, idx) in cells()" :key="idx">
                <div class="min-h-20 sm:min-h-24">
                    <template x-if="cell">
                        <button type="button"
                            x-on:click="toggleDate(cell, $event)"
                            x-on:dblclick="openSingleEditor(cell)"
                            :aria-pressed="isSelected(cell.iso) ? 'true' : 'false'"
                            :class="[
                                cell.status === 'all_day' ? 'border-cvsu-green/30 bg-cvsu-green-50/50 text-cvsu-ink hover:border-cvsu-green' : '',
                                ['am_only', 'pm_only', 'custom'].includes(cell.status) ? 'border-amber-300 bg-amber-50/70 text-amber-950 hover:border-amber-500' : '',
                                cell.status === 'closed' ? 'border-red-200 bg-red-50/90 text-red-800 hover:border-red-400' : '',
                                cell.status === 'unconfigured' ? 'border-gray-200 bg-gray-50 text-gray-500 hover:border-cvsu-green' : '',
                                isSelected(cell.iso) ? 'ring-2 ring-cvsu-green ring-offset-1 border-cvsu-green!' : ''
                            ]"
                            class="cvsu-btn-hover relative flex h-full w-full flex-col items-start justify-between rounded-xl border p-2 text-left text-xs">
                            <div class="flex w-full items-center justify-between gap-1">
                                <span class="text-sm font-bold" x-text="cell.day"></span>
                                <span x-show="isSelected(cell.iso)" x-cloak
                                    class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-cvsu-green text-[10px] font-bold text-white"
                                    aria-hidden="true">&#10003;</span>
                            </div>
                            <span class="line-clamp-2 text-[10px] font-semibold leading-tight" x-text="cell.summary"></span>
                        </button>
                    </template>
                </div>
            </template>
        </div>
    </div>

    {{-- Modal: Configure Single or Multiple Claiming Dates --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
        <div x-on:click.outside="modalOpen = false" class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h2 class="text-lg font-semibold text-cvsu-ink" x-text="modalTitle()"></h2>
                <button type="button" x-on:click="modalOpen = false" aria-label="Close modal" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100">&times;</button>
            </div>

            <form method="POST" action="{{ $action }}" class="mt-4 space-y-4">
                @csrf
                <template x-for="iso in selectedDates" :key="iso">
                    <input type="hidden" name="slot_dates[]" :value="iso">
                </template>

                <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3">
                    <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                        Target Dates (<span x-text="selectedDates.length"></span>)
                    </p>
                    <div class="flex max-h-24 flex-wrap gap-1.5 overflow-y-auto">
                        <template x-for="iso in selectedDates" :key="iso">
                            <span class="inline-flex items-center rounded-full border border-gray-200 bg-white px-2.5 py-0.5 font-mono text-[11px] font-medium text-cvsu-ink" x-text="iso"></span>
                        </template>
                    </div>
                </div>

                <div>
                    <label for="cal-mode" class="mb-1.5 block text-sm font-medium text-gray-700">Availability Mode *</label>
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

                <div x-show="mode === 'unavailable' && totalSelectedBooked() > 0" x-cloak
                    class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                    <strong>Heads up:</strong> <span x-text="totalSelectedBooked()"></span> active student appointment(s) exist on the selected date(s). Disabling them will notify affected students to reschedule.
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
                    <x-ui.button type="button" variant="outline" x-on:click="modalOpen = false">Cancel</x-ui.button>
                    <x-ui.button type="submit" variant="primary" busy x-text="submitLabel()"></x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
