<x-layouts.portal role="admin" active="settings" title="Settings">
<div x-data="{
        amLimit: 60,
        pmLimit: 60,
        rescheduleLimit: 2,
        blockWeekends: true,
        selectedMonth: '2026-12',
        blockedDates: ['2026-12-08', '2026-12-25', '2026-12-30', '2026-12-31'],
        newBlockedDate: '',
        signatoryName: 'EDWINA O. RODEROS, RPm',
        signatoryTitle: 'University Registrar',
        signatorySignature: null,
        init() {
            try {
                const sched = JSON.parse(localStorage.getItem('cvsu_schedule_config') || 'null');
                if (sched) {
                    this.amLimit = sched.amLimit ?? 60;
                    this.pmLimit = sched.pmLimit ?? 60;
                    this.blockWeekends = sched.blockWeekends ?? true;
                    this.blockedDates = Array.isArray(sched.blockedDates) ? sched.blockedDates : this.blockedDates;
                }
                const sig = JSON.parse(localStorage.getItem('cvsu_registrar_signatory') || 'null');
                if (sig) {
                    this.signatoryName = sig.name || this.signatoryName;
                    this.signatoryTitle = sig.title || this.signatoryTitle;
                    this.signatorySignature = sig.signature || null;
                }
            } catch (e) {}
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
                cells.push({ day: d, iso, isWeekend: dow === 0 || dow === 6 });
            }
            return cells;
        },
        isBlocked(cell) {
            if (!cell) return false;
            return (this.blockWeekends && cell.isWeekend) || this.blockedDates.includes(cell.iso);
        },
        toggleDate(cell) {
            if (!cell) return;
            if (this.blockWeekends && cell.isWeekend) return;
            if (this.blockedDates.includes(cell.iso)) {
                this.blockedDates = this.blockedDates.filter(d => d !== cell.iso);
            } else {
                this.blockedDates.push(cell.iso);
                this.blockedDates.sort();
            }
        },
        addHoliday() {
            if (!this.newBlockedDate || this.blockedDates.includes(this.newBlockedDate)) return;
            this.blockedDates.push(this.newBlockedDate);
            this.blockedDates.sort();
            this.newBlockedDate = '';
        },
        pickSignature(e) {
            const file = e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = () => { this.signatorySignature = reader.result; };
            reader.readAsDataURL(file);
        },
        saveAll() {
            try {
                localStorage.setItem('cvsu_schedule_config', JSON.stringify({
                    amLimit: Number(this.amLimit) || 60,
                    pmLimit: Number(this.pmLimit) || 60,
                    blockWeekends: this.blockWeekends,
                    blockedDates: this.blockedDates,
                }));
                localStorage.setItem('cvsu_registrar_signatory', JSON.stringify({
                    name: this.signatoryName.trim() || 'University Registrar',
                    title: this.signatoryTitle.trim() || 'University Registrar',
                    signature: this.signatorySignature,
                }));
            } catch (e) {}
            this.$dispatch('toast', { message: 'Settings saved for this session (Schedule limits, blocked dates & Registrar signatory updated).', type: 'success' });
        }
    }">
    <x-ui.page-header title="System settings" subtitle="Configure claiming slot limits, monthly blocked dates, and the Registrar signatory printed on the ID." :crumbs="[['System administration', '/admin'], ['Settings', null]]" />

    <div class="grid max-w-5xl gap-6">
        {{-- Claiming Batches (60 AM / 60 PM, no Default Location) --}}
        <x-ui.card title="Claiming slot capacity">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.field label="AM slot capacity (per day)" name="am_limit" type="number" x-model="amLimit" hint="Client standard: 60 AM slots" />
                <x-ui.field label="PM slot capacity (per day)" name="pm_limit" type="number" x-model="pmLimit" hint="Client standard: 60 PM slots" />
                <x-ui.field label="Reschedule limit" name="limit" type="number" x-model="rescheduleLimit" hint="Max reschedules per student." />
            </div>
        </x-ui.card>

        {{-- Monthly Slot & Holiday Blocker --}}
        <x-ui.card title="Monthly claiming calendar &amp; blocked dates">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 pb-4">
                <div class="flex flex-wrap items-center gap-4">
                    <div>
                        <label for="admin-month" class="mb-1 block text-xs font-medium text-gray-600">Select month</label>
                        <input id="admin-month" type="month" x-model="selectedMonth" class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25">
                    </div>
                    <label class="mt-4 flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" x-model="blockWeekends" class="h-4 w-4 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green">
                        Automatically block Saturdays &amp; Sundays
                    </label>
                </div>
                <div class="flex items-end gap-2">
                    <div>
                        <label for="holiday-date" class="mb-1 block text-xs font-medium text-gray-600">Block specific holiday / date</label>
                        <input id="holiday-date" type="date" x-model="newBlockedDate" class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-cvsu-green focus:outline-none">
                    </div>
                    <x-ui.button type="button" variant="outline" size="sm" x-on:click="addHoliday()">Block date</x-ui.button>
                </div>
            </div>

            <div class="mt-4">
                <div class="grid grid-cols-7 gap-1.5 text-center text-xs font-semibold text-gray-500">
                    <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                </div>
                <div class="mt-2 grid grid-cols-7 gap-1.5">
                    <template x-for="(cell, idx) in monthDays()" :key="idx">
                        <div class="min-h-14">
                            <template x-if="cell">
                                <button type="button" x-on:click="toggleDate(cell)"
                                    :disabled="blockWeekends && cell.isWeekend"
                                    :class="isBlocked(cell)
                                        ? 'border-red-200 bg-red-50 text-red-700'
                                        : 'border-cvsu-green/25 bg-cvsu-green-50/60 text-cvsu-ink hover:border-cvsu-green'"
                                    class="flex h-full w-full flex-col items-start justify-between rounded-lg border p-2 text-left text-xs transition disabled:cursor-not-allowed disabled:opacity-70">
                                    <span class="font-semibold" x-text="cell.day"></span>
                                    <span class="text-[10px] font-medium" x-text="isBlocked(cell) ? 'Blocked' : (amLimit + ' AM / ' + pmLimit + ' PM')"></span>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>
                <p class="mt-3 text-xs text-gray-500">Click any weekday to block/unblock it for holidays or campus events. Changes sync with the Student Claiming Calendar.</p>
            </div>
        </x-ui.card>

        {{-- Configurable University Registrar Signatory (Not Hardcoded) --}}
        <x-ui.card title="University Registrar signatory (ID Back Layout)">
            <p class="mb-4 text-xs text-gray-500">Displayed on the back of the CvSU Student ID preview and printing template. Update here whenever the signatory changes.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field label="Signatory full name *" name="signatory_name" x-model="signatoryName" placeholder="EDWINA O. RODEROS, RPm" />
                <x-ui.field label="Official title *" name="signatory_title" x-model="signatoryTitle" placeholder="University Registrar" />
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700">Signatory e-signature image (PNG/JPG)</label>
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            <x-ui.icon name="upload" class="h-4 w-4 text-cvsu-green" />
                            <span>Upload signatory signature</span>
                            <input type="file" accept="image/png,image/jpeg" class="sr-only" x-on:change="pickSignature($event)">
                        </label>
                        <div class="flex h-14 min-w-44 items-center justify-center rounded-lg border border-gray-200 bg-white px-4">
                            <img :src="signatorySignature || '{{ asset('images/sample-signature.svg') }}'" alt="Registrar signatory preview" class="max-h-10 object-contain">
                        </div>
                    </div>
                </div>
            </div>
        </x-ui.card>

        <div><x-ui.button type="button" x-on:click="saveAll()">Save settings</x-ui.button></div>
    </div>
</div>
</x-layouts.portal>
