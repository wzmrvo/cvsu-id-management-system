<x-layouts.portal :role="$role ?? 'registrar'" active="records" title="Records &amp; CSV Import">
    @php
        $prefix = $role ?? 'registrar';
        $systemFields = [
            'ignore' => 'Ignore column',
            'student_number' => 'Student number (required)',
            'last_name' => 'Last name (required)',
            'first_name' => 'First name (required)',
            'middle_name' => 'Middle name',
            'program' => 'Program (required)',
            'sex' => 'Sex',
            'blood_type' => 'Blood type',
            'guardian_name' => 'Guardian name',
            'guardian_contact' => 'Guardian contact',
            'academic_year' => 'Academic year (optional)',
            'semester' => 'Semester (optional)',
            'year_level' => 'Year level (optional)',
            'section' => 'Section (optional)',
            'email' => 'Email (optional)',
            'address' => 'Address (optional)',
        ];
    @endphp

    <x-ui.page-header title="Official records &amp; CSV import" subtitle="Upload, map columns, preview changes, and apply official CvSU student records safely." :crumbs="[[$prefix === 'admin' ? 'System administration' : 'Registrar workspace', route($prefix === 'admin' ? 'admin.dashboard' : 'registrar.overview')], ['Records', null]]">
        <x-slot:actions>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="outline" size="sm" href="{{ route($prefix.'.records.export') }}">Download Live Master CSV</x-ui.button>
                <x-ui.button variant="outline" size="sm" href="{{ route($prefix.'.records.template') }}">Download CSV template</x-ui.button>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.alert :variant="$freshness['isStale'] ? 'warning' : 'info'" class="mb-6">
        <p class="font-semibold">
            Official records as of:
            {{ $freshness['lastImportAt'] ? $freshness['lastImportAt']->format('M j, Y · g:i A') : 'No completed import yet' }}
        </p>
        @if ($freshness['isStale'])
            <p class="mt-1 text-xs">Records are older than {{ $freshness['staleDays'] }} days (or not yet imported). Please upload a fresh official CSV.</p>
        @endif
    </x-ui.alert>

    @if ($activeImport !== null && $activeImport->status === 'uploaded')
        <x-ui.card title="Step 2 · Map CSV columns ({{ $activeImport->filename }})" class="mb-6">
            <form method="POST" action="{{ route($prefix.'.records.stage', $activeImport) }}" class="space-y-4">
                @csrf
                <p class="text-sm text-gray-600">Match each column from your CSV file to the portal field. Required: <strong>student_number, last_name, first_name, program</strong> (or <strong>student_number</strong> only for Remove).</p>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($headers as $csvHeader)
                        <div class="rounded-lg border border-gray-200 p-3">
                            <label class="block truncate text-xs font-semibold text-cvsu-ink" title="{{ $csvHeader }}">{{ $csvHeader }}</label>
                            <select name="mapping[{{ $csvHeader }}]" class="mt-1.5 min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base sm:text-sm">
                                @foreach ($systemFields as $val => $label)
                                    <option value="{{ $val }}" @selected(($suggestedMapping[$csvHeader] ?? 'ignore') === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">
                    <label class="inline-flex items-center gap-2 text-xs text-gray-700">
                        <input type="checkbox" name="save_default_mapping" value="1" checked class="rounded border-gray-300 text-cvsu-green">
                        Save as default column mapping profile
                    </label>
                    <x-ui.button type="submit" busy>Generate preview</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @elseif ($activeImport !== null && $activeImport->status === 'previewed')
        <x-ui.card title="Step 3 · Preview import ({{ $activeImport->operation?->label() }})" class="mb-6">
            <x-slot:actions>
                <x-ui.button variant="outline" size="sm" href="{{ route($prefix.'.records.errors', $activeImport) }}">Download error CSV</x-ui.button>
            </x-slot:actions>

            <x-ui.alert variant="warning" class="mb-4">
                <strong>Nothing has been saved yet.</strong> Review the summary below before confirming.
            </x-ui.alert>

            <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-lg border border-gray-200 p-3"><p class="text-xs text-gray-500">New</p><p class="text-lg font-semibold text-cvsu-green">{{ $activeImport->counts_new }}</p></div>
                <div class="rounded-lg border border-gray-200 p-3"><p class="text-xs text-gray-500">Updated</p><p class="text-lg font-semibold">{{ $activeImport->counts_updated }}</p></div>
                <div class="rounded-lg border border-gray-200 p-3"><p class="text-xs text-gray-500">Unchanged</p><p class="text-lg font-semibold">{{ $activeImport->counts_unchanged }}</p></div>
                <div class="rounded-lg border border-gray-200 p-3"><p class="text-xs text-gray-500">Invalid / Dup</p><p class="text-lg font-semibold text-red-700">{{ $activeImport->counts_invalid + $activeImport->counts_duplicate_in_file }}</p></div>
                @if ($activeImport->counts_conflicts > 0)
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3"><p class="text-xs text-amber-800">Manual conflicts</p><p class="text-lg font-semibold text-amber-900">{{ $activeImport->counts_conflicts }}</p></div>
                @endif
                @if ($missingCount > 0)
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3"><p class="text-xs text-amber-800">Missing from file</p><p class="text-lg font-semibold text-amber-900">{{ $missingCount }}</p></div>
                @endif
                @if ($activeImport->counts_removed > 0)
                    <div class="rounded-lg border border-gray-200 p-3"><p class="text-xs text-gray-500">Status updates</p><p class="text-lg font-semibold">{{ $activeImport->counts_removed }}</p></div>
                @endif
            </div>

            @if ($sampleRows->isNotEmpty())
                <x-ui.table :headers="['Row', 'Student No.', 'Action', 'Masked Preview', 'Issues']" class="mb-4">
                    @foreach ($sampleRows as $row)
                        @php $d = $row->normalized ?? []; @endphp
                        <tr>
                            <td class="px-4 py-2 text-xs text-gray-500">{{ $row->row_number }}</td>
                            <td class="px-4 py-2 font-mono text-xs">{{ $row->student_number }}</td>
                            <td class="px-4 py-2 text-xs font-semibold">{{ strtoupper($row->action->value) }}</td>
                            <td class="px-4 py-2 text-xs text-gray-600">
                                {{ ($d['last_name'] ?? '') . ', ' . ($d['first_name'] ?? '') }}
                                @if (!empty($d['guardian_contact'])) · {{ $norm->maskPhone($d['guardian_contact']) }} @endif
                                @if (!empty($d['guardian_name'])) · {{ $norm->maskName($d['guardian_name']) }} @endif
                            </td>
                            <td class="px-4 py-2 text-xs text-red-700">{{ collect($row->errors ?? [])->pluck('message')->implode('; ') ?: '—' }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif

            <form method="POST" action="{{ route($prefix.'.records.confirm', $activeImport) }}" class="mt-4 space-y-3 border-t border-gray-100 pt-4">
                @csrf
                @if ($activeImport->counts_conflicts > 0)
                    <div>
                        <label class="block text-xs font-semibold text-cvsu-ink">Conflict resolution for manually edited fields</label>
                        <select name="conflict_resolution" class="mt-1 min-h-[44px] w-full max-w-xs rounded-lg border border-gray-300 bg-white px-3 py-2 text-base sm:text-sm">
                            <option value="keep_mine">Keep manual edits (recommended)</option>
                            <option value="use_csv">Use CSV values</option>
                        </select>
                    </div>
                @endif

                @if ($activeImport->operation?->value === 'sync')
                    <x-ui.field label="Type SYNC to confirm master list sync *" name="typed_confirm" placeholder="SYNC" required />
                    @if ($missingCount > 0)
                        <label class="flex items-center gap-2 text-xs text-amber-800">
                            <input type="checkbox" name="sync_override" value="1" class="rounded border-gray-300 text-cvsu-green">
                            Override missing-records threshold if exceeded
                        </label>
                        <x-ui.field label="Override reason (if needed)" name="sync_override_reason" placeholder="Reason for large change in student count" />
                    @endif
                @endif

                <x-ui.button type="submit" busy>Confirm &amp; apply import</x-ui.button>
            </form>
        </x-ui.card>
    @endif

    <div x-data="{ addOpen: false, editOpen: false, editUrl: '', editRecord: {}, showExtraAdd: false, showExtraEdit: false }" class="mb-6">
    <x-ui.card title="Live Student Records ({{ $records->total() }})">
        <x-slot:actions>
            <x-ui.button type="button" size="sm" @click="addOpen = true">+ Add student</x-ui.button>
        </x-slot:actions>

        <form method="GET" action="{{ route($prefix.'.records') }}" class="mb-4 flex flex-wrap gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search student no., name, program, or AY..." class="min-h-[40px] flex-1 rounded-lg border border-gray-300 px-3 py-1.5 text-sm">
            <x-ui.button type="submit" size="sm" variant="outline">Search</x-ui.button>
            @if ($search !== '')
                <x-ui.button href="{{ route($prefix.'.records') }}" size="sm" variant="ghost">Clear</x-ui.button>
            @endif
        </form>

        @if ($records->isEmpty())
            <p class="text-sm text-gray-500">No student records found.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Student No.</th>
                            <th class="px-3 py-2 font-semibold">Name</th>
                            <th class="px-3 py-2 font-semibold">Program &amp; Term</th>
                            <th class="px-3 py-2 font-semibold">Source</th>
                            <th class="px-3 py-2 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($records as $rec)
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 py-2.5 font-mono font-semibold text-cvsu-ink">{{ $rec->student_number }}</td>
                                <td class="px-3 py-2.5">
                                    <p class="font-medium text-gray-900">{{ $rec->last_name }}, {{ $rec->first_name }} {{ $rec->middle_name }}</p>
                                    <p class="text-[11px] text-gray-500">{{ $rec->email ?? '—' }}</p>
                                </td>
                                <td class="px-3 py-2.5 text-gray-700">
                                    <p>{{ $rec->program }}</p>
                                    <p class="text-[11px] text-gray-500">{{ $rec->year_level ?? '—' }} {{ $rec->section ? '· '.$rec->section : '' }} {{ $rec->academic_year ? '· AY '.$rec->academic_year : '' }}</p>
                                </td>
                                <td class="px-3 py-2.5">
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ ! empty($rec->manual_fields) || $rec->source === 'manual' ? 'bg-amber-50 text-amber-800' : 'bg-gray-100 text-gray-700' }}">
                                        {{ $rec->source === 'manual' ? 'Manual' : (! empty($rec->manual_fields) ? 'CSV + Edited' : 'CSV') }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            data-record="{{ json_encode([
                                                'student_number' => $rec->student_number,
                                                'last_name' => $rec->last_name,
                                                'first_name' => $rec->first_name,
                                                'middle_name' => $rec->middle_name ?? '',
                                                'program' => $rec->program,
                                                'year_level' => $rec->year_level ?? '',
                                                'section' => $rec->section ?? '',
                                                'academic_year' => $rec->academic_year ?? '',
                                                'semester' => $rec->semester ?? '',
                                                'email' => $rec->email ?? '',
                                                'sex' => $rec->sex ?? '',
                                                'blood_type' => $rec->blood_type ?? '',
                                                'guardian_name' => $rec->guardian_name ?? '',
                                                'guardian_contact' => $rec->guardian_contact ?? '',
                                                'address' => $rec->address ?? '',
                                            ]) }}"
                                            @click="editRecord = JSON.parse($el.dataset.record); editUrl = '{{ route($prefix.'.records.manual-edit', $rec) }}'; editOpen = true"
                                            class="font-semibold text-cvsu-green hover:underline"
                                        >Edit</button>
                                        <button
                                            type="button"
                                            @click="$dispatch('open-confirm-delete', {
                                                title: 'Move student record to Trash',
                                                message: 'Move {{ addslashes($rec->last_name) }}, {{ addslashes($rec->first_name) }} ({{ $rec->student_number }}) to Trash?',
                                                actionUrl: '{{ route($prefix.'.records.manual-delete', $rec) }}',
                                                method: 'DELETE',
                                                permanent: false
                                            })"
                                            class="font-semibold text-red-700 hover:underline"
                                        >Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $records->links() }}</div>
        @endif
    </x-ui.card>

        {{-- Add Student Modal (matches CSV template attributes) --}}
        <div x-show="addOpen" x-cloak @keydown.escape.window="addOpen = false" @click="addOpen = false" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl ring-1 ring-gray-200 max-h-[90dvh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <h3 class="text-base font-bold text-gray-900">Add Student Record</h3>
                    <button type="button" @click="addOpen = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100">✕</button>
                </div>
                <form method="POST" action="{{ route($prefix.'.records.manual-add') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <x-ui.field label="Student number *" name="student_number" placeholder="e.g. 202400059" required />
                    <x-ui.field label="Program *" name="program" placeholder="e.g. Bachelor of Science in Information Technology" required />
                    <x-ui.field label="Last name *" name="last_name" required />
                    <x-ui.field label="First name *" name="first_name" required />
                    <x-ui.field label="Middle name" name="middle_name" />
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Sex</label>
                        <select name="sex" class="min-h-[42px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                            <option value="">—</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Blood type</label>
                        <select name="blood_type" class="min-h-[42px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                            <option value="">—</option>
                            @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bt)
                                <option value="{{ $bt }}">{{ $bt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-ui.field label="Guardian name" name="guardian_name" />
                    <x-ui.field label="Guardian contact" name="guardian_contact" placeholder="09XX-XXX-XXXX" />
                    <div class="sm:col-span-2">
                        <button type="button" @click="showExtraAdd = !showExtraAdd" class="text-xs font-semibold text-cvsu-green hover:underline">
                            <span x-text="showExtraAdd ? '− Hide optional portal fields' : '+ Show optional portal fields (email, year, AY, address)'"></span>
                        </button>
                    </div>
                    <template x-if="showExtraAdd">
                        <div class="sm:col-span-2 grid gap-3 sm:grid-cols-2">
                            <x-ui.field label="CvSU email" name="email" type="email" />
                            <x-ui.field label="Year level" name="year_level" placeholder="e.g. 1st year" />
                            <x-ui.field label="Section" name="section" />
                            <x-ui.field label="Academic year" name="academic_year" placeholder="2026-2027" />
                            <x-ui.field label="Semester" name="semester" placeholder="1st" />
                            <div class="sm:col-span-2"><x-ui.field label="Address" name="address" /></div>
                        </div>
                    </template>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-3 border-t border-gray-100">
                        <x-ui.button type="button" variant="outline" @click="addOpen = false">Cancel</x-ui.button>
                        <x-ui.button type="submit">Save student</x-ui.button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit Student Modal (matches CSV template attributes) --}}
        <div x-show="editOpen" x-cloak @keydown.escape.window="editOpen = false" @click="editOpen = false" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl ring-1 ring-gray-200 max-h-[90dvh] overflow-y-auto" @click.stop>
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <h3 class="text-base font-bold text-gray-900">Edit Record · <span class="font-mono" x-text="editRecord.student_number"></span></h3>
                    <button type="button" @click="editOpen = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100">✕</button>
                </div>
                <form method="POST" :action="editUrl" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <div><label class="block text-xs font-medium text-gray-700 mb-1">Last name *</label><input type="text" name="last_name" x-model="editRecord.last_name" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs font-medium text-gray-700 mb-1">First name *</label><input type="text" name="first_name" x-model="editRecord.first_name" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs font-medium text-gray-700 mb-1">Middle name</label><input type="text" name="middle_name" x-model="editRecord.middle_name" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs font-medium text-gray-700 mb-1">Program *</label><input type="text" name="program" x-model="editRecord.program" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs font-medium text-gray-700 mb-1">Sex</label><select name="sex" x-model="editRecord.sex" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white"><option value="">—</option><option value="Male">Male</option><option value="Female">Female</option></select></div>
                    <div><label class="block text-xs font-medium text-gray-700 mb-1">Blood type</label><select name="blood_type" x-model="editRecord.blood_type" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white"><option value="">—</option>@foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bt)<option value="{{ $bt }}">{{ $bt }}</option>@endforeach</select></div>
                    <div><label class="block text-xs font-medium text-gray-700 mb-1">Guardian name</label><input type="text" name="guardian_name" x-model="editRecord.guardian_name" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></div>
                    <div><label class="block text-xs font-medium text-gray-700 mb-1">Guardian contact</label><input type="text" name="guardian_contact" x-model="editRecord.guardian_contact" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></div>
                    <div class="sm:col-span-2">
                        <button type="button" @click="showExtraEdit = !showExtraEdit" class="text-xs font-semibold text-cvsu-green hover:underline">
                            <span x-text="showExtraEdit ? '− Hide optional portal fields' : '+ Show optional portal fields (email, year, AY, address)'"></span>
                        </button>
                    </div>
                    <template x-if="showExtraEdit">
                        <div class="sm:col-span-2 grid gap-3 sm:grid-cols-2">
                            <div><label class="block text-xs font-medium text-gray-700 mb-1">Email</label><input type="email" name="email" x-model="editRecord.email" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></div>
                            <div><label class="block text-xs font-medium text-gray-700 mb-1">Year level</label><input type="text" name="year_level" x-model="editRecord.year_level" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></div>
                            <div><label class="block text-xs font-medium text-gray-700 mb-1">Section</label><input type="text" name="section" x-model="editRecord.section" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></div>
                            <div><label class="block text-xs font-medium text-gray-700 mb-1">Academic year</label><input type="text" name="academic_year" x-model="editRecord.academic_year" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></div>
                            <div><label class="block text-xs font-medium text-gray-700 mb-1">Semester</label><input type="text" name="semester" x-model="editRecord.semester" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></div>
                            <div class="sm:col-span-2"><label class="block text-xs font-medium text-gray-700 mb-1">Address</label><input type="text" name="address" x-model="editRecord.address" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></div>
                        </div>
                    </template>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-3 border-t border-gray-100">
                        <x-ui.button type="button" variant="outline" @click="editOpen = false">Cancel</x-ui.button>
                        <x-ui.button type="submit">Save changes</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <x-ui.card title="Step 1 · Upload CSV file" class="mb-6">
        <form method="POST" action="{{ route($prefix.'.records.upload') }}" enctype="multipart/form-data" class="space-y-5" x-data="{ op: '{{ old('operation', 'add_new') }}' }">
            @csrf
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700">Choose import operation *</label>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['add_new', 'Add new only', 'Creates new students; skips existing numbers.'],
                        ['update', 'Update existing', 'Updates changed fields on existing records.'],
                        ['sync', 'Sync full list', 'Adds + updates + flags missing students.'],
                        ['remove', 'Mark status (CSV)', 'Marks CSV students Graduated / Withdrawn / Inactive.'],
                    ] as [$val, $title, $desc])
                        <label
                            @click="op = '{{ $val }}'"
                            :class="op === '{{ $val }}' ? 'border-cvsu-green bg-cvsu-green-50/60 ring-2 ring-cvsu-green/20' : 'border-gray-200 bg-white hover:border-gray-300'"
                            class="flex cursor-pointer flex-col justify-between rounded-xl border p-3.5 transition"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-cvsu-ink">{{ $title }}</span>
                                <input type="radio" name="operation" value="{{ $val }}" x-model="op" class="h-4 w-4 text-cvsu-green focus:ring-cvsu-green">
                            </div>
                            <p class="mt-1.5 text-xs text-gray-600">{{ $desc }}</p>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="csv-file" class="mb-1.5 block text-sm font-medium text-gray-700">CSV file *</label>
                    <input id="csv-file" type="file" name="csv" accept=".csv,text/csv" required class="block min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base sm:text-sm">
                </div>
                <div x-show="op === 'remove'" x-cloak>
                    <label for="remove_target_status" class="mb-1.5 block text-sm font-medium text-gray-700">Target academic status *</label>
                    <select id="remove_target_status" name="remove_target_status" class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base sm:text-sm">
                        <option value="graduated">Graduated</option>
                        <option value="withdrawn">Withdrawn</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <x-ui.field label="Note / reason (optional)" name="note" placeholder="e.g. Registrar batch 1" />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">
                <label class="inline-flex items-center gap-2 text-xs text-gray-700">
                    <input type="checkbox" name="allow_same_file" value="1" class="rounded border-gray-300 text-cvsu-green">
                    Import same file again (requires reason above)
                </label>
                <x-ui.button type="submit" busy><x-ui.icon name="upload" /> Upload &amp; map columns</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <x-ui.card title="Import history" flush class="mb-6">
        @if ($imports->isEmpty())
            <div class="p-6"><x-ui.empty-state icon="folder" title="No imports yet" text="Uploaded CSV batches will appear here." /></div>
        @else
            <x-ui.table :headers="['File', 'Operation', 'Summary', 'Status', 'By / When', 'Actions']">
                @foreach ($imports as $imp)
                    @php
                        $statusTone = match ($imp->status) {
                            'completed' => 'bg-emerald-100 text-emerald-800',
                            'previewed', 'uploaded', 'staged' => 'bg-amber-100 text-amber-800',
                            'rolled_back', 'failed' => 'bg-red-100 text-red-800',
                            default => 'bg-gray-100 text-gray-700',
                        };
                    @endphp
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-2.5 text-xs font-medium text-cvsu-ink">{{ $imp->filename }}</td>
                        <td class="px-4 py-2.5 text-xs text-gray-600">{{ $imp->operation?->label() ?? 'Sync' }}</td>
                        <td class="px-4 py-2.5 text-xs text-gray-600">
                            <span class="text-emerald-700 font-medium">+{{ $imp->counts_new }}</span> ·
                            <span>~{{ $imp->counts_updated }}</span> ·
                            <span class="{{ $imp->counts_invalid > 0 ? 'text-red-700 font-medium' : '' }}">!{{ $imp->counts_invalid }}</span>
                        </td>
                        <td class="px-4 py-2.5 text-xs">
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $statusTone }}">{{ ucfirst(str_replace('_', ' ', $imp->status)) }}</span>
                        </td>
                        <td class="px-4 py-2.5 text-xs text-gray-500">{{ $imp->importer?->name ?? '—' }} · {{ $imp->created_at?->format('M j, Y · g:i A') }}</td>
                        <td class="px-4 py-2.5 text-xs">
                            <div class="flex flex-wrap items-center gap-2.5">
                                @if (in_array($imp->status, ['uploaded', 'previewed'], true))
                                    <a href="{{ route($prefix.'.records', ['import' => $imp->id]) }}" class="font-semibold text-cvsu-green hover:underline">Open</a>
                                @endif
                                <a href="{{ route($prefix.'.records.errors', $imp) }}" class="text-gray-600 hover:underline">Errors</a>
                                @if ($imp->status === 'completed' && $loop->first)
                                    <form method="POST" action="{{ route($prefix.'.records.rollback', $imp) }}">
                                        @csrf
                                        <button type="submit" class="text-amber-700 hover:underline">Roll back</button>
                                    </form>
                                @endif
                                <button
                                    type="button"
                                    @click="$dispatch('open-confirm-delete', {
                                        title: 'Move CSV import to Trash',
                                        message: 'Import {{ $imp->filename }} will be moved to Trash. Existing official student records are preserved.',
                                        actionUrl: '{{ route($prefix.'.records.destroy', $imp) }}',
                                        method: 'DELETE',
                                        permanent: false
                                    })"
                                    class="text-red-700 hover:underline"
                                >Delete</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>

    <details class="rounded-xl border border-gray-200 bg-white shadow-xs">
        <summary class="cursor-pointer list-none px-5 py-3.5 text-sm font-semibold text-cvsu-ink hover:bg-gray-50">
            Audit history log ({{ ($importHistoryLogs ?? collect())->count() }} recent events)
        </summary>
        <div class="border-t border-gray-100">
            @if (($importHistoryLogs ?? collect())->isEmpty())
                <div class="p-6"><x-ui.empty-state icon="clock" title="No import audit events yet" text="Uploads, confirmations, rollbacks, and deletions are recorded here." /></div>
            @else
                <x-ui.table :headers="['Event', 'Actor', 'Details', 'Timestamp']">
                    @foreach ($importHistoryLogs as $log)
                        @php
                            $eventLabel = match ($log->action) {
                                'records.import_uploaded' => 'Uploaded CSV',
                                'records.import_confirmed' => 'Confirmed & applied',
                                'records.import_rolled_back' => 'Rolled back import',
                                'records.import_deleted' => 'Deleted import',
                                'records.manual_edit' => 'Manual record edit',
                                default => $log->action,
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-2.5 text-xs font-semibold text-cvsu-ink">{{ $eventLabel }}</td>
                            <td class="px-4 py-2.5 text-xs text-gray-600">{{ $log->actor?->name ?? 'System' }}</td>
                            <td class="px-4 py-2.5 text-xs text-gray-600">
                                @if (!empty($log->metadata['filename'])) <span class="font-medium">{{ $log->metadata['filename'] }}</span> · @endif
                                {{ $log->metadata['operation'] ?? '' }}
                            </td>
                            <td class="px-4 py-2.5 text-xs text-gray-500">{{ $log->occurred_at?->format('M j, Y · g:i A') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </div>
    </details>
</x-layouts.portal>
