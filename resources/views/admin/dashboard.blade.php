<x-layouts.portal role="admin" active="dashboard" title="Admin dashboard">
    <x-ui.page-header title="Dashboard" subtitle="System accounts and recent audit activity." :crumbs="[['System administration', null], ['Dashboard', null]]" />
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-3">
        <x-ui.stat label="Staff &amp; admin accounts" :value="(string) $staffCount" :hint="$pendingStaffCount . ' pending approval'" icon="users" />
        <x-ui.stat label="Pending staff requests" :value="(string) $pendingStaffCount" hint="Awaiting verification" icon="shield" />
        <x-ui.stat label="Recent audit events" :value="(string) $recentLogs->count()" hint="Hash-chained log" icon="clock" />
    </div>
    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card title="Recent activity" flush class="lg:col-span-2">
            <x-slot:actions><a href="{{ route('admin.activity') }}" class="text-xs font-semibold text-cvsu-green hover:underline">View all</a></x-slot:actions>
            @if ($recentLogs->isEmpty())
                <div class="p-6"><p class="text-sm text-gray-500">No activity recorded yet.</p></div>
            @else
                <x-ui.table :headers="['Time', 'Staff / Student', 'Action']">
                    @foreach ($recentLogs as $log)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $log->occurred_at->format('M j, g:i A') }}</td>
                            <td class="px-4 py-3 font-medium">{{ $log->actor?->name ?? 'System' }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $log->action }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
        <x-ui.card title="Quick actions">
            <div class="grid gap-2">
                <x-ui.button variant="outline" href="{{ route('admin.users.new') }}"><x-ui.icon name="plus" /> Add staff / admin</x-ui.button>
                <x-ui.button variant="outline" href="{{ route('admin.reports') }}"><x-ui.icon name="download" /> Reports &amp; CSV export</x-ui.button>
                <x-ui.button variant="outline" href="{{ route('admin.settings') }}"><x-ui.icon name="settings" /> System settings</x-ui.button>
            </div>
        </x-ui.card>
    </div>
</x-layouts.portal>
