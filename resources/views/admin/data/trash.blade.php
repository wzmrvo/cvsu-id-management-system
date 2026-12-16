<x-layouts.portal role="admin" active="data" title="Trash · Data Management">
    <x-ui.page-header title="Trash" subtitle="Restore soft-trashed batches or permanently purge expired items." :crumbs="[['System administration', route('admin.dashboard')], ['Data Management', route('admin.data.overview')], ['Trash', null]]" />

    @include('admin.data._nav', ['tab' => 'trash'])

    @if (empty($trashedSummary))
        <x-ui.card>
            <p class="text-sm text-gray-600">Trash is currently empty.</p>
        </x-ui.card>
    @else
        <div class="space-y-4">
            @foreach ($trashedSummary as $key => $group)
                <x-ui.card :title="$group['category']->label()">
                    <div class="space-y-3">
                        @foreach ($group['batches'] as $batch)
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-100 bg-gray-50 p-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900">{{ $batch->total }} item(s) · Batch <code>{{ $batch->trash_batch_id ?? 'single' }}</code></p>
                                    <p class="text-xs text-gray-600">Trashed: {{ $batch->trashed_at }} · Reason: {{ $batch->reason ?? '—' }}</p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        @click="$dispatch('open-data-wizard', { category: '{{ $key }}', action: 'restore', batchId: '{{ $batch->trash_batch_id }}' })"
                                        class="rounded-lg bg-cvsu-green px-3 py-1.5 text-xs font-semibold text-white"
                                    >
                                        Restore
                                    </button>
                                    @if ($allowHardDelete)
                                        <button
                                            type="button"
                                            @click="$dispatch('open-data-wizard', { category: '{{ $key }}', action: 'purge', batchId: '{{ $batch->trash_batch_id }}' })"
                                            class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white"
                                        >
                                            Purge permanently
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif

    @include('admin.data._wizard', ['cooldownSeconds' => $cooldownSeconds])
</x-layouts.portal>
