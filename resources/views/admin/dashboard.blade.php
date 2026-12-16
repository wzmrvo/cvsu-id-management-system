<x-layouts.portal role="admin" active="dashboard" title="Admin dashboard">
    <x-ui.page-header title="Dashboard" subtitle="System accounts and recent audit activity." :crumbs="[['System administration', null], ['Dashboard', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif

    @if (! empty($systemHealth['ephemeral_storage_warning']))
        <x-ui.alert variant="warning" class="mb-6">
            Uploads are on ephemeral container storage; configure a persistent disk or S3/R2.
        </x-ui.alert>
    @endif

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-3">
        <x-ui.stat label="Staff &amp; admin accounts" :value="(string) $staffCount" :hint="$pendingStaffCount . ' pending approval'" icon="users" />
        <x-ui.stat label="Pending staff requests" :value="(string) $pendingStaffCount" hint="Awaiting verification" icon="shield" />
        <x-ui.stat label="Recent audit events" :value="(string) $recentLogs->count()" hint="Hash-chained log" icon="clock" />
    </div>

    <x-ui.card title="System health" class="mb-6">
        @php
            $dbOk = ($systemHealth['db'] ?? 'error') === 'ok';
            $schedState = $systemHealth['scheduler_state'] ?? 'amber';
            $failedCount = (int) ($systemHealth['queues']['failed'] ?? 0);
            $pendingCount = (int) ($systemHealth['queues']['pending'] ?? 0);
            $diskPct = (float) ($systemHealth['disk_free_percent'] ?? 0);
        @endphp
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 p-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-gray-500">Database &amp; App</span>
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $dbOk ? 'bg-cvsu-green-50 text-cvsu-green-dark' : 'bg-red-50 text-red-700' }}">
                        {{ $dbOk ? 'Green · OK' : 'Red · Error' }}
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-gray-600">{{ $dbOk ? 'Database connection is healthy.' : 'Cannot connect to database.' }}</p>
            </div>

            <div class="rounded-xl border border-gray-200 p-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-gray-500">Background Queues</span>
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $failedCount > 0 ? 'bg-red-50 text-red-700' : ($pendingCount > 25 ? 'bg-amber-50 text-amber-800' : 'bg-cvsu-green-50 text-cvsu-green-dark') }}">
                        {{ $failedCount > 0 ? 'Red · '.$failedCount.' failed' : ($pendingCount > 25 ? 'Amber · Busy' : 'Green · Clear') }}
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-gray-600">Pending: <strong>{{ $pendingCount }}</strong> · Failed: <strong>{{ $failedCount }}</strong></p>
                @if ($failedCount > 0)
                    <div class="mt-2 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('admin.system.failed-jobs.retry') }}">
                            @csrf
                            <x-ui.button type="submit" size="sm" variant="outline">Retry failed</x-ui.button>
                        </form>
                        <form method="POST" action="{{ route('admin.system.failed-jobs.clear') }}">
                            @csrf
                            <x-ui.button type="submit" size="sm" variant="danger-outline">Clear failed</x-ui.button>
                        </form>
                    </div>
                @endif
            </div>

            <div class="rounded-xl border border-gray-200 p-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-gray-500">Scheduler Heartbeat</span>
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $schedState === 'green' ? 'bg-cvsu-green-50 text-cvsu-green-dark' : 'bg-amber-50 text-amber-800' }}">
                        {{ $schedState === 'green' ? 'Green · Active' : 'Amber · Waiting' }}
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-gray-600">
                    {{ $systemHealth['scheduler_heartbeat'] ? 'Last tick: '.\Illuminate\Support\Carbon::parse($systemHealth['scheduler_heartbeat'])->diffForHumans() : 'No heartbeat recorded yet (starts with schedule:work).' }}
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 p-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-gray-500">Mail &amp; Disk Free</span>
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $diskPct < 10 ? 'bg-red-50 text-red-700' : ($diskPct < 20 ? 'bg-amber-50 text-amber-800' : 'bg-cvsu-green-50 text-cvsu-green-dark') }}">
                        {{ number_format($diskPct, 1) }}% free
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-gray-600">Last mail: <strong>{{ $systemHealth['last_mail'] ?? 'none yet' }}</strong></p>
                @if (isset($fileStorage))
                    <p class="mt-1 text-xs text-gray-600">Files: <strong>{{ $fileStorage['used_mb'] }} / {{ $fileStorage['limit_mb'] }} MB</strong> ({{ $fileStorage['percent'] }}%)</p>
                @endif
            </div>
        </div>
    </x-ui.card>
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
