<x-layouts.portal role="registrar" active="claiming_calendar" title="Claiming calendar">
<div x-data="{
        selectedMonth: '2026-12',
        amLimit: 60,
        pmLimit: 60,
        blockWeekends: true,
        blockedDates: [],
        blockedReasons: {},
        modalOpen: false,
        editingIso: '',
        editingLabel: '',
        editingBlocked: true,
        init() {
            const cfg = window.claimingSchedule.getScheduleConfig();
            this.amLimit = cfg.amLimit;
            this.pmLimit = cfg.pmLimit;
            this.blockWeekends = cfg.blockWeekends;
            this.blockedDates = [...cfg.blockedDates];
            this.blockedReasons = { ...cfg.blockedReasons };
        },
        monthDays() {
            const [y, m] = this.selectedMonth.split('-').map(Number);
            const firstDay = new Date(y, m - 1, 1).getDay();
            const total = new Date(y, m, 0).getDate();
            const cells = [];
            for (let i = 0; i < firstDay; i++) cells.push(null);
            for (let d = 1; d <= total; d++) {
                const iso = `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                const dow = new Date(y, m - 1, d).getDay();
                const isWeekend = dow === 0 || dow === 6;
                const customBlocked = this.blockedDates.includes(iso);
                const reason = customBlocked ? (this.blockedReasons[iso] || 'Unavailable / Event') : (this.blockWeekends && isWeekend ? (dow === 0 ? 'Sunday' : 'Saturday') : '');
                cells.push({ day: d, iso, isWeekend, customBlocked, blocked: customBlocked || (this.blockWeekends && isWeekend), reason });
            }
            return cells;
        },
        openDateEditor(cell) {
            if (!cell) return;
            this.editingIso = cell.iso;
            this.editingBlocked = cell.customBlocked;
            this.editingLabel = this.blockedReasons[cell.iso] || (cell.isWeekend ? (new Date(cell.iso + 'T00:00:00').getDay() === 0 ? 'Sunday' : 'Saturday') : 'CvSU Special Event');
            this.modalOpen = true;
        },
        saveDateEdit() {
            if (this.editingBlocked) {
                if (!this.blockedDates.includes(this.editingIso)) {
                    this.blockedDates.push(this.editingIso);
                    this.blockedDates.sort();
                }
                this.blockedReasons[this.editingIso] = this.editingLabel.trim() || 'Unavailable / Event';
            } else {
                this.blockedDates = this.blockedDates.filter(d => d !== this.editingIso);
                delete this.blockedReasons[this.editingIso];
            }
            try {
                localStorage.setItem('cvsu_schedule_config', JSON.stringify({
                    amLimit: this.amLimit,
                    pmLimit: this.pmLimit,
                    blockWeekends: this.blockWeekends,
                    blockedDates: this.blockedDates,
                    blockedReasons: this.blockedReasons,
                }));
            } catch (e) {}
            this.modalOpen = false;
            this.$dispatch('toast', {
                message: this.editingBlocked
                    ? this.editingIso + ' marked unavailable (' + this.blockedReasons[this.editingIso] + ').'
                    : this.editingIso + ' is now open for claiming.',
                type: 'success'
            });
        }
    }">
    <x-ui.page-header title="Claiming calendar" subtitle="Cancel or mark specific dates unavailable for CvSU events, holidays, or emergencies and add a reason label." :crumbs="[['Registrar workspace', '/registrar'], ['Claiming day', '/registrar/claiming'], ['Claiming calendar', null]]" />

    <x-ui.card title="Monthly Claiming Availability (60 AM / 60 PM)">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 pb-4">
            <p class="max-w-xl text-sm text-gray-600">
                Click any date to mark it unavailable and set the reason students will see (e.g., <span class="font-medium text-cvsu-ink">CvSU Foundation Day</span> or <span class="font-medium text-cvsu-ink">Emergency / Suspension</span>).
            </p>
            <div>
                <label for="staff-cal-month" class="mb-1 block text-xs font-medium text-gray-600">Month</label>
                <input id="staff-cal-month" type="month" x-model="selectedMonth" class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25">
            </div>
        </div>

        <div class="mt-4">
            <div class="grid grid-cols-7 gap-2 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
            </div>
            <div class="mt-2 grid grid-cols-7 gap-2">
                <template x-for="(cell, idx) in monthDays()" :key="idx">
                    <div class="min-h-24">
                        <template x-if="cell">
                            <button type="button" x-on:click="openDateEditor(cell)"
                                :class="cell.blocked
                                    ? 'border-red-200 bg-red-50/90 text-red-800 hover:border-red-400'
                                    : 'border-cvsu-green/25 bg-cvsu-green-50/40 text-cvsu-ink hover:border-cvsu-green'"
                                class="cvsu-btn-hover flex h-full w-full flex-col items-start justify-between rounded-xl border p-2.5 text-left text-xs">
                                <span class="text-sm font-bold" x-text="cell.day"></span>
                                <span x-show="cell.blocked" class="line-clamp-2 text-[10px] font-semibold leading-tight text-red-700" x-text="cell.reason"></span>
                                <span x-show="!cell.blocked" class="text-[10px] font-medium text-cvsu-green" x-text="amLimit + ' AM / ' + pmLimit + ' PM'"></span>
                            </button>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </x-ui.card>

    {{-- Modal: Edit Date Availability & Reason Label --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
        <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
            <h2 class="text-lg font-semibold text-cvsu-ink">Edit Claiming Date · <span class="text-cvsu-green" x-text="editingIso"></span></h2>
            <p class="mt-1 text-xs text-gray-500">Students will see this label on the claiming calendar if the date is marked unavailable.</p>

            <form class="mt-4 space-y-4" x-on:submit.prevent="saveDateEdit()">
                <label class="flex items-center gap-2.5 rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm font-medium text-cvsu-ink">
                    <input type="checkbox" x-model="editingBlocked" class="h-4 w-4 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green">
                    <span>Mark this date as unavailable / cancelled</span>
                </label>

                <div x-show="editingBlocked">
                    <x-ui.field label="Reason / Event Label *" name="reason_label" x-model="editingLabel" placeholder="e.g., CvSU Foundation Day, Typhoon Suspension, Holiday" />
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach(['CvSU Special Event', 'Emergency / Suspension', 'National Holiday', 'System Maintenance'] as $preset)
                            <button type="button" x-on:click="editingLabel = '{{ $preset }}'" class="rounded-full border border-gray-200 bg-gray-50 px-2.5 py-1 text-[11px] font-medium text-gray-700 hover:border-cvsu-green hover:text-cvsu-green">{{ $preset }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button type="button" variant="outline" x-on:click="modalOpen = false">Cancel</x-ui.button>
                    <x-ui.button type="submit">Save date status</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-layouts.portal>
