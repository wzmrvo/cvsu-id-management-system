<x-layouts.portal role="registrar" active="records" title="Records &amp; CSV Import">
    <x-ui.page-header title="Application records &amp; CSV import" subtitle="Import official CvSU student records via CSV into the database and browse application history." :crumbs="[['Registrar workspace', route('registrar.overview')], ['Records', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.card title="Import official CvSU student records (CSV)" class="mb-6">
        <form method="POST" action="{{ route('registrar.records.import-csv') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-4">
            @csrf
            <div class="min-w-0 flex-1">
                <label for="csv-file" class="mb-1 block text-sm font-medium text-gray-700">Select `.csv` file *</label>
                <input id="csv-file" type="file" name="csv" accept=".csv,text/csv" required class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-gray-500">Required columns: <code>student_number, last_name, first_name, program</code> (optional: <code>middle_name, sex, blood_type, guardian_name, guardian_contact</code>).</p>
            </div>
            <label class="flex items-center gap-2 text-xs text-gray-700">
                <input type="checkbox" name="dry_run" value="1" class="rounded border-gray-300 text-cvsu-green">
                Dry run (validate only)
            </label>
            <x-ui.button type="submit" busy><x-ui.icon name="upload" /> Import CSV to database</x-ui.button>
        </form>

        @if ($imports->isNotEmpty())
            <div class="mt-4 border-t border-gray-100 pt-3">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">Recent CSV imports</p>
                <ul class="space-y-1 text-xs text-gray-600">
                    @foreach ($imports as $imp)
                        <li><span class="font-medium text-cvsu-ink">{{ $imp->filename }}</span> — {{ $imp->rows_ok }} ok, {{ $imp->rows_failed }} failed ({{ $imp->created_at->format('M j, Y · g:i A') }})</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-ui.card>

    <x-ui.card title="Application records" flush>
        @if ($applications->isEmpty())
            <div class="p-6"><x-ui.empty-state icon="folder" title="No applications recorded yet" text="Submitted student applications will appear here." /></div>
        @else
            <x-ui.table :headers="['Student', 'Public ID', 'Program', 'Date submitted', 'Status']">
                @foreach ($applications as $app)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3"><p class="font-medium">{{ $app->first_name }} {{ $app->last_name }}</p><p class="font-mono text-xs text-gray-500">{{ $app->student_number }}</p></td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $app->public_id }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $app->program }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $app->submitted_at?->format('M j, Y') ?? '—' }}</td>
                        <td class="px-4 py-3"><x-ui.badge :status="$app->status->value === 'needs_correction' ? 'correction' : ($app->status->value === 'submitted' ? 'review' : $app->status->value)" /></td>
                    </tr>
                @endforeach
            </x-ui.table>
            <div class="p-4">{{ $applications->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.portal>
