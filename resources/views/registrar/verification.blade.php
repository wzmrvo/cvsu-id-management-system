<x-layouts.portal role="registrar" active="verification" title="First verification">
<div x-data="{
        q: '',
        tab: 'all',
        college: 'All colleges',
        sortOrder: 'nearest',
        rows: [
            { num: '202406340', name: 'Loraine R. Peliña', college: 'CEIT', program: 'BS Information Technology', type: 'lost', submitted: 'Dec 6, 2026 · 10:15 AM', claimingIso: '2026-12-08', claiming: 'Dec 8, 2026 (AM)', status: 'review' },
            { num: '2024-10352', name: 'Juan Miguel Santos', college: 'CEIT', program: 'BS Information Technology', type: 'new', submitted: 'Dec 6, 2026 · 9:42 AM', claimingIso: '2026-12-09', claiming: 'Dec 9, 2026 (AM)', status: 'review' },
            { num: '2023-08871', name: 'Alyssa Mae Bautista', college: 'CEMDS', program: 'BS Business Administration', type: 'lost', submitted: 'Dec 5, 2026 · 3:15 PM', claimingIso: '2026-12-09', claiming: 'Dec 9, 2026 (PM)', status: 'review' },
            { num: '2024-11204', name: 'Mark Angelo Reyes', college: 'CEIT', program: 'BS Computer Science', type: 'new', submitted: 'Dec 5, 2026 · 11:20 AM', claimingIso: '2026-12-10', claiming: 'Dec 10, 2026 (AM)', status: 'review' },
            { num: '2022-05512', name: 'Sophia Anne Mendoza', college: 'CON', program: 'BS Nursing', type: 'new', submitted: 'Dec 4, 2026 · 4:30 PM', claimingIso: '2026-12-11', claiming: 'Dec 11, 2026 (PM)', status: 'review' },
            { num: '2023-04419', name: 'Carlo Paolo Ramos', college: 'CAS', program: 'BS Psychology', type: 'lost', submitted: 'Dec 4, 2026 · 2:10 PM', claimingIso: '2026-12-14', claiming: 'Dec 14, 2026 (AM)', status: 'correction' },
        ],
        filteredRows() {
            const list = this.rows.filter(r => {
                if (this.tab === 'new' && r.type !== 'new') return false;
                if (this.tab === 'lost' && r.type !== 'lost') return false;
                if (this.tab === 'correction' && r.status !== 'correction') return false;
                if (this.college !== 'All colleges' && r.college !== this.college) return false;
                if (this.q && !(r.name + ' ' + r.num + ' ' + r.program).toLowerCase().includes(this.q.toLowerCase())) return false;
                return true;
            });
            return list.sort((a, b) => this.sortOrder === 'nearest'
                ? a.claimingIso.localeCompare(b.claimingIso)
                : b.claimingIso.localeCompare(a.claimingIso));
        }
    }">
    <x-ui.page-header title="First verification" subtitle="Sorted by latest &amp; nearest date for approval. Review New ID and Lost ID (Affidavit of Loss) applications." :crumbs="[['Registrar workspace', '/registrar'], ['First verification', null]]" />

    <x-ui.card flush>
        {{-- Interactive Filter Tabs --}}
        <div class="flex flex-wrap gap-2 border-b border-gray-100 px-4 pt-3">
            @foreach([
                ['all', 'All Applications (216)'],
                ['new', 'New ID (189)'],
                ['lost', 'Lost ID · Affidavit of Loss (18)'],
                ['correction', 'Resubmitted (9)'],
            ] as [$k, $label])
                <button type="button" x-on:click="tab = '{{ $k }}'"
                    :class="tab === '{{ $k }}' ? 'border-b-2 border-cvsu-green text-cvsu-green font-semibold' : 'text-gray-500 hover:text-cvsu-ink'"
                    class="px-3 py-2.5 text-xs sm:text-sm transition">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 p-4">
            <div class="relative min-w-0 flex-1">
                <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input type="search" x-model="q" placeholder="Search by name, student number, or program" class="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25">
            </div>
            <select x-model="college" class="rounded-lg border border-gray-300 px-3 py-2 text-sm" aria-label="College">
                <option>All colleges</option><option>CEIT</option><option>CEMDS</option><option>CAS</option><option>CON</option>
            </select>
            <select x-model="sortOrder" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-cvsu-ink" aria-label="Sort">
                <option value="nearest">Nearest claiming date first (1-day lead rule)</option>
                <option value="farthest">Farthest / Oldest first</option>
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Student number</th>
                        <th class="px-4 py-3">Student name</th>
                        <th class="px-4 py-3">Type / Requirement</th>
                        <th class="px-4 py-3">Program</th>
                        <th class="px-4 py-3">Date submitted</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    <template x-for="row in filteredRows()" :key="row.num">
                        <tr class="cvsu-row-hover hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-medium" x-text="row.num"></td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-cvsu-ink" x-text="row.name"></p>
                                <p class="text-xs text-gray-500" x-text="row.college + ' · Claim: ' + row.claiming"></p>
                            </td>
                            <td class="px-4 py-3">
                                <span x-show="row.type === 'new'" class="inline-flex items-center rounded-full bg-cvsu-green-50 px-2.5 py-0.5 text-xs font-medium text-cvsu-green">New ID · Auto-verified</span>
                                <span x-show="row.type === 'lost'" class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Lost ID · Affidavit</span>
                            </td>
                            <td class="px-4 py-3 text-gray-600" x-text="row.program"></td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600" x-text="row.submitted"></td>
                            <td class="px-4 py-3">
                                <span x-show="row.status === 'review'" class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700">In review</span>
                                <span x-show="row.status === 'correction'" class="inline-flex rounded-full bg-orange-50 px-2.5 py-0.5 text-xs font-medium text-orange-700">Correction</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a :href="'{{ url('/registrar/verification/review') }}?type=' + row.type"
                                   class="cvsu-btn-hover inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-cvsu-ink hover:border-cvsu-green hover:text-cvsu-green">
                                    Review
                                </a>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <x-ui.pagination :from="1" :to="6" :total="216" />
    </x-ui.card>
</div>
</x-layouts.portal>
