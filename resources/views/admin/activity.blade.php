<x-layouts.portal role="admin" active="activity" title="Activity log">
    <x-ui.page-header title="Activity log" subtitle="Append-only, hash-chained audit history." :crumbs="[['System administration', route('admin.dashboard')], ['Activity log', null]]">
        <x-slot:actions>
            @if ($chainValid)
                <span class="inline-flex items-center gap-1.5 rounded-full bg-cvsu-green-50 px-3 py-1 text-xs font-semibold text-cvsu-green">Hash chain verified</span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Hash chain integrity warning</span>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mb-6">
        <form method="GET" action="{{ route('admin.activity') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-0 flex-1"><x-ui.field label="Filter by action" name="action" value="{{ request('action') }}" placeholder="e.g., auth.login, application.status" /></div>
            <x-ui.button type="submit" variant="outline">Filter</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card title="Audit events" flush>
        <x-ui.table :headers="['Date / time', 'Staff / Student', 'Role', 'Action', 'Subject']">
            @foreach ($logs as $log)
                <tr class="hover:bg-gray-50">
                    <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $log->occurred_at->format('M j, Y · g:i A') }}</td>
                    <td class="px-4 py-3 font-medium">{{ $log->actor?->name ?? 'System' }}</td>
                    <td class="px-4 py-3 text-xs text-gray-500">{{ $log->actor_role ?? 'system' }}</td>
                    <td class="px-4 py-3 font-mono text-xs">{{ $log->action }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $log->subject_id ?? '—' }}</td>
                </tr>
            @endforeach
        </x-ui.table>
        <div class="p-4">{{ $logs->links() }}</div>
    </x-ui.card>
</x-layouts.portal>
