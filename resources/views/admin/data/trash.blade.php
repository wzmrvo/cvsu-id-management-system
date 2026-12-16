<x-layouts.portal role="admin" active="data" title="Trash · Data Management">
    <x-ui.page-header title="Trash" subtitle="Restore soft-trashed items or permanently delete them." :crumbs="[['System administration', route('admin.dashboard')], ['Data Management', route('admin.data.overview')], ['Trash', null]]" />

    @include('admin.data._nav', ['tab' => 'trash'])

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    @if (! $allowHardDelete)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            <strong>Permanent deletion is currently locked:</strong> You can still restore any item from Trash below. To enable <strong>Delete permanently</strong>, ask your server administrator to set <code>ALLOW_DATA_HARD_DELETE=true</code> (and <code>ALLOW_DESTRUCTIVE_IN_PRODUCTION=true</code> in production).
        </div>
    @endif

    @if (empty($trashedSummary))
        <x-ui.card>
            <p class="text-sm text-gray-600">Trash is currently empty. Items deleted from Student accounts, User accounts, CSV records, or Data Management appear here.</p>
        </x-ui.card>
    @else
        <div class="space-y-4">
            @foreach ($trashedSummary as $key => $group)
                <x-ui.card :title="$group['category']->label()">
                    <div class="space-y-3">
                        @foreach ($group['batches'] as $batch)
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-100 bg-gray-50 p-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-gray-900">{{ $batch->total }} item(s)</p>
                                    <p class="text-xs text-gray-600">
                                        Trashed: {{ \Illuminate\Support\Carbon::parse($batch->trashed_at)->timezone('Asia/Manila')->format('M j, Y · g:i A') }}
                                        @if ($batch->reason)
                                            · {{ $batch->reason }}
                                        @endif
                                    </p>
                                    @if (! empty($batch->items))
                                        <ul class="mt-2 flex flex-wrap gap-1.5">
                                            @foreach ($batch->items as $itemLabel)
                                                <li class="rounded-md bg-white px-2 py-0.5 text-[11px] font-medium text-gray-700 ring-1 ring-gray-200">{{ $itemLabel }}</li>
                                            @endforeach
                                            @if ($batch->total > count($batch->items))
                                                <li class="rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600">+{{ $batch->total - count($batch->items) }} more</li>
                                            @endif
                                        </ul>
                                    @endif
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('admin.data.trash.restore') }}">
                                        @csrf
                                        <input type="hidden" name="category" value="{{ $key }}">
                                        <input type="hidden" name="batch_id" value="{{ $batch->trash_batch_id }}">
                                        <x-ui.button type="submit" size="sm">Restore</x-ui.button>
                                    </form>
                                    <button
                                        type="button"
                                        @disabled(! $allowHardDelete)
                                        data-items="{{ json_encode($batch->items ?? []) }}"
                                        @click="$dispatch('open-confirm-delete', {
                                            title: 'Delete permanently from Trash',
                                            message: 'Permanently delete {{ $batch->total }} item(s) in {{ addslashes($group['category']->label()) }}?',
                                            items: JSON.parse($el.dataset.items || '[]'),
                                            totalCount: {{ (int) $batch->total }},
                                            actionUrl: '{{ route('admin.data.trash.purge', ['category' => $key, 'batch_id' => $batch->trash_batch_id]) }}',
                                            method: 'DELETE',
                                            permanent: true
                                        })"
                                        class="inline-flex min-h-[40px] items-center justify-center gap-2 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        {{ $allowHardDelete ? 'Delete permanently' : 'Delete permanently (Locked)' }}
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</x-layouts.portal>
