<x-layouts.portal role="registrar" active="records" title="Records &amp; CSV Import">
<div x-data="{
        tab: 'all',
        q: '',
        importedStudents: [],
        importError: '',
        importSuccess: '',
        init() {
            try {
                this.importedStudents = JSON.parse(localStorage.getItem('cvsu_imported_students') || '[]');
            } catch (e) {}
        },
        downloadSampleCsv() {
            const csv = [
                'student_number,last_name,first_name,middle_name,program,sex,blood_type,guardian_name,guardian_contact',
                '202499001,Dela Cruz,Daniel,R.,Bachelor of Science in Information Technology,Male,O+,Maria Dela Cruz,0917-123-4567',
                '202499002,Reyes,Angela,M.,Bachelor of Science in Computer Science,Female,A+,Roberto Reyes,0918-234-5678',
                '202499003,Mendoza,Paolo,S.,Bachelor of Science in Nursing,Male,B+,Lucia Mendoza,0919-345-6789'
            ].join('\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'cvsu-student-records-sample.csv';
            a.click();
            URL.revokeObjectURL(url);
        },
        parseCsvLine(line) {
            const result = [];
            let current = '';
            let inQuotes = false;
            for (let i = 0; i < line.length; i++) {
                const ch = line[i];
                if (ch === '&quot;' || ch === String.fromCharCode(34)) {
                    inQuotes = !inQuotes;
                } else if (ch === ',' && !inQuotes) {
                    result.push(current.trim());
                    current = '';
                } else {
                    current += ch;
                }
            }
            result.push(current.trim());
            return result;
        },
        handleCsvUpload(event) {
            this.importError = '';
            this.importSuccess = '';
            const file = event.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = () => {
                const text = String(reader.result || '').trim();
                const lines = text.split(/\r?\n/).filter(l => l.trim() !== '');
                if (lines.length < 2) {
                    this.importError = 'CSV must contain a header row and at least one student record.';
                    return;
                }
                const headers = this.parseCsvLine(lines[0]).map(h => h.toLowerCase().replace(/[^a-z0-9_]/g, '_'));
                const parsed = [];
                for (let i = 1; i < lines.length; i++) {
                    const cols = this.parseCsvLine(lines[i]);
                    const row = {};
                    headers.forEach((h, idx) => { row[h] = cols[idx] || ''; });
                    const sn = row.student_number || row.student_no || row.id_number || '';
                    if (!sn) continue;
                    parsed.push({
                        student_number: sn,
                        last_name: row.last_name || row.surname || '',
                        first_name: row.first_name || row.given_name || '',
                        middle_name: row.middle_name || row.mi || '',
                        program: row.program || row.course || '',
                        sex: row.sex || '',
                        blood_type: row.blood_type || '',
                        guardian_name: row.guardian_name || '',
                        guardian_contact: row.guardian_contact || ''
                    });
                }
                if (!parsed.length) {
                    this.importError = 'No valid rows with student_number found in this CSV.';
                    return;
                }
                this.importedStudents = parsed;
                try {
                    localStorage.setItem('cvsu_imported_students', JSON.stringify(parsed));
                } catch (e) {}
                this.importSuccess = parsed.length + ' student record(s) imported! You can now look them up in Student → ID Application.';
                this.$dispatch('toast', { message: this.importSuccess, type: 'success' });
            };
            reader.readAsText(file);
        },
        clearImported() {
            this.importedStudents = [];
            this.importSuccess = '';
            try { localStorage.removeItem('cvsu_imported_students'); } catch (e) {}
        }
    }">
    <x-ui.page-header title="Application records &amp; CSV import" subtitle="Import official CvSU student records via CSV for automatic student lookup, and search application history." :crumbs="[['Registrar workspace', '/registrar'], ['Records', null]]" />

    {{-- Official CvSU Student Records CSV Import --}}
    <x-ui.card title="Import official CvSU student records (CSV)" class="mb-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="max-w-2xl text-sm text-gray-600">
                <p>Upload the registrar's <span class="font-medium text-cvsu-ink">.csv</span> file so students' <span class="font-medium">Student Number, Full Name, and Program</span> autofill and verify automatically during ID application.</p>
                <p class="mt-1 text-xs text-gray-500">Expected columns: <code class="rounded bg-gray-100 px-1 py-0.5">student_number, last_name, first_name, middle_name, program</code> (optional: <code class="rounded bg-gray-100 px-1 py-0.5">sex, blood_type, guardian_name, guardian_contact</code>).</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="button" variant="outline" size="sm" x-on:click="downloadSampleCsv()">
                    <x-ui.icon name="download" class="h-4 w-4" /> Download sample CSV
                </x-ui.button>
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-cvsu-green px-3.5 py-2 text-xs font-semibold text-white hover:bg-cvsu-green-dark">
                    <x-ui.icon name="upload" class="h-4 w-4" />
                    <span>Upload CSV file</span>
                    <input type="file" accept=".csv,text/csv" class="sr-only" x-on:change="handleCsvUpload($event)">
                </label>
            </div>
        </div>

        <p x-show="importError" x-cloak role="alert" class="mt-3 text-xs font-medium text-red-700" x-text="importError"></p>
        <p x-show="importSuccess" x-cloak class="mt-3 rounded-lg bg-cvsu-green-50 px-3 py-2 text-xs font-medium text-cvsu-green-dark" x-text="importSuccess"></p>

        <div x-show="importedStudents.length > 0" x-cloak class="mt-4 overflow-hidden rounded-lg border border-gray-200">
            <div class="flex items-center justify-between bg-gray-50 px-3 py-2 text-xs">
                <span class="font-semibold text-cvsu-ink"><span x-text="importedStudents.length"></span> CSV record(s) active for student lookup</span>
                <button type="button" x-on:click="clearImported()" class="font-medium text-red-700 hover:underline">Clear imported CSV</button>
            </div>
            <div class="max-h-48 overflow-y-auto">
                <table class="min-w-full divide-y divide-gray-200 text-xs">
                    <thead class="bg-white text-left font-semibold text-gray-500">
                        <tr>
                            <th class="px-3 py-2">Student Number</th>
                            <th class="px-3 py-2">Name</th>
                            <th class="px-3 py-2">Program</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        <template x-for="st in importedStudents" :key="st.student_number">
                            <tr>
                                <td class="px-3 py-2 font-mono font-medium" x-text="st.student_number"></td>
                                <td class="px-3 py-2" x-text="[st.first_name, st.middle_name, st.last_name].filter(Boolean).join(' ')"></td>
                                <td class="px-3 py-2 text-gray-600" x-text="st.program"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card flush>
        <x-ui.tabs :tabs="['all' => 'All', 'claimed' => 'Claimed', 'rejected' => 'Rejected']" />
        <div class="border-b border-gray-100 p-4">
            <div class="relative"><x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
            <input type="search" x-model="q" placeholder="Search by name, student number, or reference" class="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25"></div>
        </div>
        <x-ui.table :headers="['Student', 'Reference', 'Date submitted', 'Status', 'Processed by']">
            @foreach([
                ['Loraine R. Peliña', '202406340', 'CVSU-261206-001', 'Dec 6', 'claimed', 'Mario L. Reyes'],
                ['Juan Miguel Santos', '2024-10352', 'CVSU-261124-042', 'Nov 19', 'claimed', 'Mario L. Reyes'],
                ['Sophia Anne Mendoza', '2022-05512', 'CVSU-261125-011', 'Nov 17', 'scheduled', 'Mario L. Reyes'],
                ['Carlo Paolo Ramos', '2023-04419', '—', 'Nov 16', 'rejected', 'Mario L. Reyes'],
                ['Rafael M. Garcia', '2023-06377', 'CVSU-261123-017', 'Nov 15', 'missed', 'Mario L. Reyes'],
            ] as [$n, $num, $ref, $d, $st, $by])
                <tr class="hover:bg-gray-50" x-show="(tab === 'all' || tab === '{{ $st }}') && (q === '' || '{{ strtolower($n . ' ' . $num . ' ' . $ref) }}'.includes(q.toLowerCase()))">
                    <td class="px-4 py-3"><p class="font-medium">{{ $n }}</p><p class="text-xs text-gray-500">{{ $num }}</p></td>
                    <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $ref }}</td><td class="px-4 py-3 text-gray-600">{{ $d }}</td>
                    <td class="px-4 py-3"><x-ui.badge :status="$st" /></td><td class="px-4 py-3 text-gray-600">{{ $by }}</td>
                </tr>
            @endforeach
        </x-ui.table>
        <x-ui.pagination :from="1" :to="5" :total="562" />
    </x-ui.card>
</div>
</x-layouts.portal>
