<x-layouts.portal :role="$role" active="students" title="Student Accounts">
    @php $prefix = $role; @endphp

    <x-ui.page-header title="Student Accounts" subtitle="Review student classifications, expected graduation years, academic status, and identity flags." :crumbs="[[$prefix === 'admin' ? 'System administration' : 'Registrar workspace', route($prefix === 'admin' ? 'admin.dashboard' : 'registrar.overview')], ['Student accounts', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.alert :variant="$freshness['isStale'] ? 'warning' : 'info'" class="mb-6">
        Official records as of: {{ $freshness['lastImportAt'] ? $freshness['lastImportAt']->format('M j, Y · g:i A') : 'No completed import yet' }}.
    </x-ui.alert>

    <x-ui.card title="Filter student accounts" class="mb-6">
        <form method="GET" action="{{ route($prefix.'.students') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <x-ui.field label="Search" name="q" value="{{ $filters['search'] }}" placeholder="Name or student number" />
            <div>
                <label for="academic_status" class="mb-1.5 block text-sm font-medium text-gray-700">Academic status</label>
                <select id="academic_status" name="academic_status" class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base sm:text-sm">
                    <option value="">All statuses</option>
                    @foreach (\App\Enums\AcademicStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected($filters['statusFilter'] === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="student_type_code" class="mb-1.5 block text-sm font-medium text-gray-700">Student type</label>
                <select id="student_type_code" name="student_type_code" class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base sm:text-sm">
                    <option value="">All types</option>
                    @foreach ($studentTypes as $opt)
                        <option value="{{ $opt->code }}" @selected($filters['typeFilter'] === $opt->code)>{{ $opt->label }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.program-select label="Program" name="program" :value="$filters['programFilter'] ?? ''" placeholder="All programs" />
            <div>
                <label for="identity_flag" class="mb-1.5 block text-sm font-medium text-gray-700">Identity flag</label>
                <select id="identity_flag" name="identity_flag" class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base sm:text-sm">
                    <option value="">All</option>
                    <option value="name_mismatch" @selected($filters['flagFilter'] === 'name_mismatch')>Name mismatch</option>
                    <option value="type_mismatch" @selected($filters['flagFilter'] === 'type_mismatch')>Type mismatch</option>
                    <option value="number_pattern_unrecognized" @selected($filters['flagFilter'] === 'number_pattern_unrecognized')>Unrecognized pattern</option>
                </select>
            </div>
            <div class="flex items-end">
                <x-ui.button type="submit" class="w-full">Apply filters</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    @if ($students->isEmpty())
        <x-ui.card><x-ui.empty-state icon="users" title="No student accounts found" text="Student accounts appear here after registration or Remove-operation status updates." /></x-ui.card>
    @else
        <div class="space-y-4">
            @foreach ($students as $student)
                @php
                    $rec = $recordsByNumber->get($student->student_number);
                    $latestApp = ($applicationsByNumber ?? collect())->get($student->student_number);
                @endphp
                <x-ui.card :title="($student->user?->name ?? trim(($rec?->first_name ?? '').' '.($rec?->last_name ?? ''))) ?: $student->student_number">
                    <x-slot:actions>
                        @php
                            $isPendingIrregular = $student->student_type_code === 'irregular' && $student->type_confirmed_at === null;
                            $typeDisplay = match ((string) ($student->student_type_code ?? '')) {
                                'new_freshman' => 'New student',
                                'regular' => 'Regular',
                                'irregular' => $isPendingIrregular ? 'Irregular · Pending confirmation' : 'Irregular',
                                default => 'Unset',
                            };
                        @endphp
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isPendingIrregular ? 'bg-amber-100 text-amber-900' : 'bg-gray-100 text-gray-700' }}">
                            {{ $typeDisplay }}
                        </span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $student->academic_status->blocksIdIssuance() ? 'bg-red-100 text-red-800' : 'bg-cvsu-green-50 text-cvsu-green-dark' }}">
                            {{ $student->academic_status->label() }}
                        </span>
                        @if ($student->identity_flag)
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">{{ $student->identity_flag }}</span>
                        @endif
                    </x-slot:actions>

                    <dl class="mb-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                        <div><dt class="text-xs text-gray-500">Student number</dt><dd class="font-mono font-medium">{{ $student->student_number }}</dd></div>
                        <div><dt class="text-xs text-gray-500">CvSU email</dt><dd class="break-all font-medium">{{ $student->user?->email ?? $rec?->email ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Program</dt><dd class="font-medium">{{ $rec?->program ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Expected graduation</dt><dd class="font-medium">{{ $student->expected_graduation_year ?? 'TBD' }} ({{ $student->expected_graduation_source }})</dd></div>
                        <div><dt class="text-xs text-gray-500">Portal account</dt><dd class="font-medium">{{ $student->user ? ($student->user->is_active ? 'Active' : 'Deactivated') : 'No portal account' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Last sign-in</dt><dd class="font-medium">{{ $student->user?->last_login_at?->format('M j, Y · g:i A') ?? 'Never' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Registered</dt><dd class="font-medium">{{ $student->user?->created_at?->format('M j, Y') ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">ID application</dt><dd class="font-medium">{{ $latestApp ? ucfirst(str_replace('_', ' ', $latestApp->status->value)) : 'None yet' }}</dd></div>
                    </dl>

                    <form method="POST" action="{{ route($prefix.'.students.update', $student) }}" x-data="{ stType: '{{ $student->student_type_code ?? '' }}' }" class="grid gap-3 border-t border-gray-100 pt-4 sm:grid-cols-2 lg:grid-cols-4">
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700">Academic status</label>
                            <select name="academic_status" class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base sm:text-sm">
                                @foreach (\App\Enums\AcademicStatus::cases() as $st)
                                    <option value="{{ $st->value }}" @selected($student->academic_status === $st)>{{ $st->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if ($prefix === 'registrar')
                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-700">Student type</label>
                                <select name="student_type_code" x-model="stType" class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base sm:text-sm">
                                    <option value="">Unset</option>
                                    @foreach ($studentTypes as $opt)
                                        <option value="{{ $opt->code }}" @selected($student->student_type_code === $opt->code)>{{ $opt->label }}</option>
                                    @endforeach
                                </select>
                                @if ($student->student_type_code === 'irregular' && $student->type_confirmed_at === null)
                                    <p class="mt-1 text-[11px] font-medium text-amber-800">Saving confirms this Irregular classification and unblocks ID printing.</p>
                                @endif
                            </div>
                            <div x-show="stType === 'irregular'" x-cloak>
                                <label class="mb-1 block text-xs font-medium text-gray-700">Irregular reason</label>
                                <select name="irregular_reason_code" class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base sm:text-sm">
                                    <option value="">None / Select reason</option>
                                    @foreach ($irregularReasons as $reasonOpt)
                                        <option value="{{ $reasonOpt->code }}" @selected($student->irregular_reason_code === $reasonOpt->code)>{{ $reasonOpt->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        @if ($prefix === 'admin')
                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-700">Student type</label>
                                <div class="flex min-h-[44px] items-center justify-between rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700">
                                    <span>{{ ucfirst((string) ($student->student_type_code ?? 'Unset')) }}@if($student->irregular_reason_code) ({{ $student->irregular_reason_code }})@endif</span>
                                    <span class="rounded-full bg-gray-200 px-2 py-0.5 text-[10px] font-semibold text-gray-700">Managed by Registrar</span>
                                </div>
                            </div>
                            <x-ui.field label="Expected grad year" name="expected_graduation_year" type="number" value="{{ $student->expected_graduation_year }}" placeholder="TBD" />
                        @endif
                        <x-ui.field label="Status change reason" name="status_reason" value="" placeholder="Required if changing status" />
                        <div class="sm:col-span-2 lg:col-span-4">
                            <x-ui.field label="Staff notes (internal only)" name="staff_notes" value="{{ $student->staff_notes }}" placeholder="Internal notes visible to Registrar and Admin only" />
                        </div>
                        <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap gap-2">
                                @if ($student->user)
                                    <a href="{{ route($prefix.'.messages.create') }}" class="inline-flex min-h-[40px] items-center rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">Message student</a>
                                @endif
                            </div>
                            <x-ui.button type="submit" size="sm">Save changes</x-ui.button>
                        </div>
                    </form>

                    @if ($prefix === 'admin' && $student->user)
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3">
                            @if ($student->user->is_active)
                                <form method="POST" action="{{ route('admin.students.deactivate', $student) }}">
                                    @csrf
                                    <x-ui.button type="submit" variant="outline" size="sm">Deactivate sign-in</x-ui.button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.students.reactivate', $student) }}">
                                    @csrf
                                    <x-ui.button type="submit" variant="outline" size="sm">Reactivate sign-in</x-ui.button>
                                </form>
                            @endif

                            <div class="ml-auto">
                                <x-ui.button
                                    type="button"
                                    variant="danger-outline"
                                    size="sm"
                                    @click="$dispatch('open-confirm-delete', {
                                        title: 'Move student account to Trash',
                                        message: 'Student {{ $student->student_number }} will be moved to Trash.',
                                        actionUrl: '{{ route('admin.students.destroy', $student) }}',
                                        method: 'DELETE',
                                        permanent: false
                                    })"
                                >Delete account</x-ui.button>
                            </div>
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
        <div class="mt-6">{{ $students->links() }}</div>
    @endif
</x-layouts.portal>
