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
        @php
            $selectableBatches = [];
            foreach ($trashedSummary as $catKey => $group) {
                foreach ($group['batches'] as $b) {
                    if (! empty($b->trash_batch_id)) {
                        $selectableBatches[] = [
                            'key' => $catKey.'|'.$b->trash_batch_id,
                            'category' => $catKey,
                            'categoryLabel' => $group['category']->label(),
                            'total' => (int) $b->total,
                            'items' => array_values((array) ($b->items ?? [])),
                        ];
                    }
                }
            }
        @endphp

        <script type="application/json" id="trash-entries-json">@json($selectableBatches)</script>

        <div
            x-data="{
                allEntries: [],
                selected: [],
                bulkModalOpen: false,
                bulkMode: 'restore',
                bulkCountdown: 0,
                bulkTimer: null,
                allowHardDelete: {{ $allowHardDelete ? 'true' : 'false' }},
                init() {
                    try {
                        const el = document.getElementById('trash-entries-json');
                        if (el) this.allEntries = JSON.parse(el.textContent || '[]');
                    } catch (e) { this.allEntries = []; }
                },
                allKeys() {
                    return this.allEntries.map(e => e.key);
                },
                allSelected() {
                    const keys = this.allKeys();
                    return keys.length > 0 && keys.every(k => this.selected.includes(k));
                },
                toggleAll() {
                    if (this.allSelected()) {
                        this.selected = [];
                    } else {
                        this.selected = this.allKeys();
                    }
                },
                categoryKeys(cat) {
                    return this.allEntries.filter(e => e.category === cat).map(e => e.key);
                },
                isCategorySelected(cat) {
                    const keys = this.categoryKeys(cat);
                    return keys.length > 0 && keys.every(k => this.selected.includes(k));
                },
                toggleCategory(cat) {
                    const keys = this.categoryKeys(cat);
                    if (this.isCategorySelected(cat)) {
                        this.selected = this.selected.filter(k => !keys.includes(k));
                    } else {
                        this.selected = Array.from(new Set(this.selected.concat(keys)));
                    }
                },
                selectedEntries() {
                    return this.allEntries.filter(e => this.selected.includes(e.key));
                },
                selectedTotalItems() {
                    return this.selectedEntries().reduce((sum, e) => sum + Number(e.total || 0), 0);
                },
                selectedPreviewItems() {
                    const list = [];
                    this.selectedEntries().forEach(e => {
                        if (Array.isArray(e.items) && e.items.length > 0) {
                            e.items.forEach(lbl => list.push(e.categoryLabel + ': ' + lbl));
                        } else {
                            list.push(e.categoryLabel + ': ' + e.total + ' item(s)');
                        }
                    });
                    return list;
                },
                openBulkModal(mode) {
                    if (this.selected.length === 0) return;
                    if (mode === 'purge' && !this.allowHardDelete) return;
                    this.bulkMode = mode;
                    this.bulkCountdown = mode === 'purge' ? 6 : 0;
                    this.bulkModalOpen = true;
                    if (this.bulkTimer) clearInterval(this.bulkTimer);
                    if (mode === 'purge') {
                        this.bulkTimer = setInterval(() => {
                            if (this.bulkCountdown > 0) {
                                this.bulkCountdown--;
                            } else {
                                clearInterval(this.bulkTimer);
                            }
                        }, 1000);
                    }
                },
                closeBulkModal() {
                    this.bulkModalOpen = false;
                    if (this.bulkTimer) clearInterval(this.bulkTimer);
                }
            }"
            @keydown.escape.window="if (bulkModalOpen) closeBulkModal()"
            class="space-y-4"
        >
            {{-- Bulk Selection Bar --}}
            <div class="sticky top-16 z-10 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white/95 p-3.5 shadow-sm backdrop-blur-xs">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex min-h-[40px] cursor-pointer items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-800 hover:bg-gray-100">
                        <input type="checkbox" :checked="allSelected()" @change="toggleAll()" class="h-4 w-4 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green">
                        <span>Select all trash</span>
                    </label>
                    <span class="text-xs font-medium text-gray-600" x-text="selected.length + ' batch(es) · ' + selectedTotalItems() + ' item(s) selected'"></span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        :disabled="selected.length === 0"
                        @click="openBulkModal('restore')"
                        class="inline-flex min-h-[40px] items-center justify-center rounded-lg bg-cvsu-green px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-cvsu-green-dark disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Restore selected
                    </button>
                    <button
                        type="button"
                        :disabled="selected.length === 0 || !allowHardDelete"
                        @click="openBulkModal('purge')"
                        class="inline-flex min-h-[40px] items-center justify-center rounded-lg border border-red-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ $allowHardDelete ? 'Delete selected permanently' : 'Delete selected (Locked)' }}
                    </button>
                </div>
            </div>

            @foreach ($trashedSummary as $key => $group)
                <x-ui.card :title="$group['category']->label()">
                    <x-slot:actions>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-100">
                            <input type="checkbox" :checked="isCategorySelected('{{ $key }}')" @change="toggleCategory('{{ $key }}')" class="h-3.5 w-3.5 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green">
                            <span>Select category</span>
                        </label>
                    </x-slot:actions>

                    <div class="space-y-3">
                        @foreach ($group['batches'] as $batch)
                            @php
                                $entryKey = ! empty($batch->trash_batch_id) ? $key.'|'.$batch->trash_batch_id : '';
                            @endphp
                            <div class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-gray-100 bg-gray-50 p-3">
                                <div class="flex min-w-0 flex-1 items-start gap-3">
                                    @if ($entryKey !== '')
                                        <input
                                            type="checkbox"
                                            value="{{ $entryKey }}"
                                            x-model="selected"
                                            aria-label="Select batch {{ $batch->trash_batch_id }}"
                                            class="mt-1 h-4 w-4 shrink-0 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green"
                                        >
                                    @endif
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
                                </div>

                                <div class="flex flex-wrap gap-2">
                                    @if ($entryKey !== '')
                                        <x-ui.button
                                            type="button"
                                            size="sm"
                                            @click="selected = ['{{ $entryKey }}']; openBulkModal('restore')"
                                        >
                                            Restore
                                        </x-ui.button>
                                    @endif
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

            {{-- Bulk Restore / Permanent Purge Confirmation Modal --}}
            <div
                x-show="bulkModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/60 p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="bulk-trash-modal-title"
            >
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl ring-1 ring-gray-200" @click.stop @click.outside="closeBulkModal()">
                    <div class="flex items-start justify-between gap-3">
                        <h2
                            id="bulk-trash-modal-title"
                            class="text-base font-bold text-gray-900"
                            x-text="bulkMode === 'purge' ? 'Delete selected Trash permanently' : 'Restore selected items from Trash'"
                        ></h2>
                        <button type="button" @click="closeBulkModal()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600" aria-label="Close">✕</button>
                    </div>

                    <p
                        class="mt-2 text-sm text-gray-600"
                        x-text="bulkMode === 'purge'
                            ? 'Permanently delete ' + selected.length + ' selected batch(es) (' + selectedTotalItems() + ' item(s)) from Trash?'
                            : 'Restore ' + selected.length + ' selected batch(es) (' + selectedTotalItems() + ' item(s)) back to active records?'"
                    ></p>

                    <div class="mt-3 max-h-40 overflow-y-auto rounded-xl border border-gray-200 bg-gray-50 p-2.5">
                        <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-gray-500">Items to be affected:</p>
                        <ul class="space-y-1 text-xs text-gray-800">
                            <template x-for="(lbl, idx) in selectedPreviewItems().slice(0, 20)" :key="idx">
                                <li class="truncate" x-text="'• ' + lbl"></li>
                            </template>
                            <template x-if="selectedPreviewItems().length > 20">
                                <li class="text-[11px] font-medium text-gray-500" x-text="'…and ' + (selectedPreviewItems().length - 20) + ' more item(s)'"></li>
                            </template>
                        </ul>
                    </div>

                    <div
                        class="mt-4 rounded-xl border px-3.5 py-2.5 text-xs"
                        :class="bulkMode === 'purge' ? 'border-red-200 bg-red-50 text-red-900' : 'border-emerald-200 bg-emerald-50 text-emerald-900'"
                    >
                        <template x-if="bulkMode === 'purge'">
                            <span><strong>Warning:</strong> This action is irreversible and cannot be undone.</span>
                        </template>
                        <template x-if="bulkMode === 'restore'">
                            <span><strong>Restore notice:</strong> Selected items will be restored from Trash immediately.</span>
                        </template>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
                        <button type="button" @click="closeBulkModal()" class="min-h-[40px] rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                            Cancel
                        </button>
                        <form
                            method="POST"
                            :action="bulkMode === 'purge' ? '{{ route('admin.data.trash.purge-bulk') }}' : '{{ route('admin.data.trash.restore-bulk') }}'"
                        >
                            @csrf
                            <template x-if="bulkMode === 'purge'">
                                <input type="hidden" name="_method" value="DELETE">
                            </template>
                            <template x-for="entry in selected" :key="entry">
                                <input type="hidden" name="entries[]" :value="entry">
                            </template>
                            <button
                                type="submit"
                                :disabled="bulkCountdown > 0"
                                class="min-h-[40px] rounded-lg px-4 py-2 text-xs font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-50"
                                :class="bulkMode === 'purge' ? 'bg-red-700 hover:bg-red-800' : 'bg-cvsu-green hover:bg-cvsu-green-dark'"
                            >
                                <span x-show="bulkCountdown > 0" x-text="'Please wait ' + bulkCountdown + 's…'"></span>
                                <span x-show="bulkCountdown === 0" x-text="bulkMode === 'purge' ? 'Delete permanently' : 'Confirm Restore'"></span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-layouts.portal>
