<x-layouts.portal role="admin" active="data" title="History · Data Management">
    <x-ui.page-header title="Data Management History" subtitle="Append-only audit log of every trash, restore, purge, and upkeep run." :crumbs="[['System administration', route('admin.dashboard')], ['Data Management', route('admin.data.overview')], ['History', null]]" />

    @include('admin.data._nav', ['tab' => 'history'])

    <x-ui.card>
        @if ($runs->isEmpty())
            <p class="text-sm text-gray-500">No data management runs recorded yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-xs">
                    <thead class="border-b border-gray-200 text-gray-500">
                        <tr>
                            <th class="py-2 pr-4">When (Manila)</th>
                            <th class="py-2 pr-4">Actor</th>
                            <th class="py-2 pr-4">Action</th>
                            <th class="py-2 pr-4">Category</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2 pr-4">Reason</th>
                            <th class="py-2">Archive</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($runs as $run)
                            <tr>
                                <td class="py-2 pr-4 whitespace-nowrap">{{ $run->created_at?->timezone('Asia/Manila')->format('M d, Y h:i A') }}</td>
                                <td class="py-2 pr-4">{{ $run->actor?->name ?? 'System' }}</td>
                                <td class="py-2 pr-4 font-semibold">{{ $run->action }}</td>
                                <td class="py-2 pr-4">{{ $run->category }}</td>
                                <td class="py-2 pr-4">{{ $run->status }}</td>
                                <td class="py-2 pr-4">{{ $run->reason ?? '—' }}</td>
                                <td class="py-2">
                                    @if ($run->archive_path)
                                        <a href="{{ route('admin.data.archive.download', $run) }}" class="font-semibold text-cvsu-green hover:underline">Download</a>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $runs->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.portal>
