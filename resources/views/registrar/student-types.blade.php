<x-layouts.portal role="registrar" active="student_types" title="Student types verification">
    <x-ui.page-header title="Student types" subtitle="Review and confirm Regular / Irregular classifications and irregular reasons." :crumbs="[['Registrar workspace', route('registrar.overview')], ['Student types', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    @if ($queue->isEmpty())
        <x-ui.card>
            <x-ui.empty-state icon="users" title="No student type reviews pending" text="Irregular sign-ups and type mismatches will appear here for Registrar verification." />
        </x-ui.card>
    @else
        <div class="space-y-4">
            @foreach ($queue as $item)
                @php
                    $rec = $recordsByNumber->get($item->student_number);
                @endphp
                <x-ui.card>
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-3">
                        <div>
                            <p class="text-sm font-semibold text-gray-900">
                                {{ $item->user?->name ?? ($rec ? trim($rec->first_name.' '.$rec->last_name) : 'Student') }}
                                <span class="ml-1 font-mono text-xs text-gray-500">{{ $item->student_number }}</span>
                            </p>
                            <p class="text-xs text-gray-600">
                                Declared: <strong>{{ ucfirst((string) ($item->declared_type_code ?? $item->student_type_code ?? 'unset')) }}</strong>
                                @if ($item->declared_reason_code || $item->irregular_reason_code)
                                    ({{ $item->declared_reason_code ?? $item->irregular_reason_code }})
                                @endif
                                · Current: <strong>{{ ucfirst((string) ($item->student_type_code ?? 'unset')) }}</strong>
                            </p>
                            @if ($rec)
                                <p class="mt-0.5 text-xs text-gray-500">
                                    Records match: {{ $rec->first_name }} {{ $rec->last_name }} · {{ $rec->program }} @if($rec->year_level)· Year {{ $rec->year_level }}@endif
                                </p>
                            @endif
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->type_confirmed_at ? 'bg-cvsu-green-50 text-cvsu-green-dark' : 'bg-amber-50 text-amber-800' }}">
                            {{ $item->type_confirmed_at ? 'Confirmed' : ucfirst(str_replace('_', ' ', (string) ($item->type_confirmation_status ?? 'pending'))) }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('registrar.student-types.decide', $item) }}" class="mt-4 grid gap-3 sm:grid-cols-4">
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700">Action</label>
                            <select name="decision" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs">
                                <option value="confirm">Confirm current type</option>
                                <option value="change">Change type / reason</option>
                                <option value="request_proof">Request proof</option>
                                <option value="reject">Reject with remarks</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700">Type (if changing)</label>
                            <select name="student_type_code" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs">
                                @foreach ($studentTypes as $opt)
                                    <option value="{{ $opt->code }}" @selected($item->student_type_code === $opt->code)>{{ $opt->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700">Irregular reason</label>
                            <select name="irregular_reason_code" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs">
                                <option value="">None</option>
                                @foreach ($irregularReasons as $opt)
                                    <option value="{{ $opt->code }}" @selected($item->irregular_reason_code === $opt->code)>{{ $opt->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700">Remarks</label>
                            <input type="text" name="remarks" value="{{ $item->type_confirmation_remarks }}" placeholder="Required for proof/reject" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs">
                        </div>
                        <div class="sm:col-span-4 flex justify-end">
                            <x-ui.button type="submit" size="sm">Apply decision</x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            @endforeach
        </div>
        <div class="mt-4">{{ $queue->links() }}</div>
    @endif
</x-layouts.portal>
