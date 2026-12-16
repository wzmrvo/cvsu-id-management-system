<x-layouts.portal role="admin" active="data" title="Activity Log Maintenance · Data Management">
    <x-ui.page-header title="Activity Log Maintenance" subtitle="Hash-chain checkpoints and contiguous log archiving." :crumbs="[['System administration', route('admin.dashboard')], ['Data Management', route('admin.data.overview')], ['Activity log', null]]" />

    @include('admin.data._nav', ['tab' => 'activity'])

    <x-ui.card title="Activity log volume" class="mb-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-2xl font-bold text-gray-900">{{ number_format($totalLogs) }} <span class="text-sm font-normal text-gray-500">total rows ({{ number_format($trashedLogs) }} in trash)</span></p>
                <p class="text-xs text-gray-500">Purges only contiguously from the oldest entry after writing a gzipped archive and hash-chain checkpoint.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="$dispatch('open-data-wizard', { category: 'activity_log', action: 'trash' })" class="rounded-lg bg-cvsu-green px-3 py-2 text-xs font-semibold text-white">Move old logs to Trash</button>
                @if ($allowHardDelete)
                    <button type="button" @click="$dispatch('open-data-wizard', { category: 'activity_log', action: 'purge' })" class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white">Archive & Purge oldest</button>
                @endif
            </div>
        </div>
    </x-ui.card>

    <x-ui.card title="Hash-chain checkpoints">
        @if ($checkpoints->isEmpty())
            <p class="text-sm text-gray-500">No archive/purge checkpoints recorded yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-xs">
                    <thead class="border-b border-gray-200 text-gray-500">
                        <tr>
                            <th class="py-2 pr-4">Date</th>
                            <th class="py-2 pr-4">Boundary ID</th>
                            <th class="py-2 pr-4">Purged</th>
                            <th class="py-2 pr-4">Boundary Hash</th>
                            <th class="py-2">Reason</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($checkpoints as $cp)
                            <tr>
                                <td class="py-2 pr-4">{{ $cp->created_at?->timezone('Asia/Manila')->format('M d, Y h:i A') }}</td>
                                <td class="py-2 pr-4">{{ $cp->boundary_log_id }}</td>
                                <td class="py-2 pr-4">{{ number_format($cp->purged_count) }}</td>
                                <td class="py-2 pr-4 font-mono">{{ \Illuminate\Support\Str::limit($cp->boundary_hash, 16) }}</td>
                                <td class="py-2">{{ $cp->reason ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    @include('admin.data._wizard', ['cooldownSeconds' => $cooldownSeconds])
</x-layouts.portal>
