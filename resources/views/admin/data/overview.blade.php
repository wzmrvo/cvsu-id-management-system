<x-layouts.portal role="admin" active="data" title="Data Management">
    <x-ui.page-header title="Data Management" subtitle="Trash, restore, archive, and storage governance." :crumbs="[['System administration', route('admin.dashboard')], ['Data Management', null]]">
        <x-slot:actions>
            <x-ui.button type="button" variant="outline" @click="$dispatch('open-clear-temp-modal')">Clear temporary data</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @include('admin.data._nav', ['tab' => 'overview'])

    @if (! empty($fileStorage['ephemeral_warning']))
        <x-ui.alert variant="warning" class="mb-4">
            Uploads are on ephemeral container storage (<code>{{ $fileStorage['disk'] }}</code>); configure a persistent volume or S3/R2.
        </x-ui.alert>
    @endif

    @if (($fileStorage['percent'] ?? 0) >= 95)
        <x-ui.alert variant="danger" class="mb-4">
            File storage is at {{ $fileStorage['percent'] }}%. New student uploads are paused until space is freed.
        </x-ui.alert>
    @elseif (($fileStorage['percent'] ?? 0) >= 85)
        <x-ui.alert variant="warning" class="mb-4">
            File storage is at {{ $fileStorage['percent'] }}%. Consider running upkeep or archiving old records.
        </x-ui.alert>
    @endif

    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Database storage meter">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-2xl font-bold text-gray-900">{{ $storage['used_mb'] }} MB <span class="text-sm font-normal text-gray-500">/ {{ $storage['limit_mb'] }} MB</span></p>
                    <p class="text-xs text-gray-500">Driver: {{ strtoupper($storage['driver']) }} · {{ $storage['percent'] }}% used</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $storage['band'] === 'critical' ? 'bg-red-100 text-red-800' : ($storage['band'] === 'warning' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                    {{ ucfirst($storage['band']) }}
                </span>
            </div>
            <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-gray-100">
                <div class="h-full {{ $storage['band'] === 'critical' ? 'bg-red-600' : ($storage['band'] === 'warning' ? 'bg-amber-500' : 'bg-cvsu-green') }}" style="width: {{ min(100, $storage['percent']) }}%"></div>
            </div>
        </x-ui.card>

        <x-ui.card title="Storage health (Uploaded files)">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-2xl font-bold text-gray-900">{{ $fileStorage['used_mb'] }} MB <span class="text-sm font-normal text-gray-500">/ {{ $fileStorage['limit_mb'] }} MB</span></p>
                    <p class="text-xs text-gray-500">Disk: {{ strtoupper($fileStorage['disk']) }} · {{ $fileStorage['percent'] }}% used · Orphans: {{ count($fileStorage['orphans'] ?? []) }} · Missing DB files: {{ $fileStorage['missing_db_files'] ?? 0 }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $fileStorage['band'] === 'critical' ? 'bg-red-100 text-red-800' : ($fileStorage['band'] === 'warning' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                    {{ ucfirst($fileStorage['band']) }}
                </span>
            </div>
            <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-gray-100">
                <div class="h-full {{ $fileStorage['band'] === 'critical' ? 'bg-red-600' : ($fileStorage['band'] === 'warning' ? 'bg-amber-500' : 'bg-cvsu-green') }}" style="width: {{ min(100, $fileStorage['percent']) }}%"></div>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2 text-[11px] text-gray-600 sm:grid-cols-4">
                @foreach ($fileStorage['breakdown'] as $bKey => $bData)
                    <div class="rounded-lg bg-gray-50 px-2.5 py-1.5">
                        <span class="font-semibold text-gray-800">{{ ucfirst(str_replace('_', ' ', $bKey)) }}</span>
                        <p>{{ $bData['count'] }} · {{ $bData['mb'] }} MB</p>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    </div>

    @if (! empty($fileStorage['table_watch']))
        <x-ui.card title="Table watch (High-growth tables)" class="mb-6">
            <div class="grid gap-2 text-xs sm:grid-cols-5">
                @foreach ($fileStorage['table_watch'] as $tw)
                    <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2">
                        <span class="font-mono text-[11px] text-gray-500">{{ $tw['table'] }}</span>
                        <p class="text-base font-bold text-gray-900">{{ number_format($tw['rows']) }} rows</p>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($categories as $key => $category)
            @if ($key === 'upkeep') @continue @endif
            <x-ui.card :title="$category->label()">
                <p class="text-xs text-gray-600 mb-3">{{ $category->description() }}</p>
                <p class="text-xs text-gray-500 mb-4">Retention floor: <strong>{{ $category->retentionFloorDays() }} days</strong></p>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        @click="$dispatch('open-data-wizard', { category: '{{ $key }}', action: 'trash' })"
                        class="rounded-lg bg-cvsu-green px-3 py-1.5 text-xs font-semibold text-white hover:bg-cvsu-green-dark"
                    >
                        Move to Trash
                    </button>
                    @if ($category->supportsAnonymize())
                        <button
                            type="button"
                            @click="$dispatch('open-data-wizard', { category: '{{ $key }}', action: 'anonymize' })"
                            class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50"
                        >
                            Anonymize
                        </button>
                    @endif
                </div>
            </x-ui.card>
        @endforeach
    </div>

    @include('admin.data._wizard', ['cooldownSeconds' => $cooldownSeconds])

    {{-- Clear temporary data confirmation modal --}}
    <div
        x-data="{ open: false }"
        x-on:open-clear-temp-modal.window="open = true"
        x-on:keydown.escape.window="open = false"
        x-show="open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4"
        style="display: none;"
    >
        <div
            @click.away="open = false"
            class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl ring-1 ring-gray-200"
        >
            <h3 class="text-base font-bold text-gray-900">Clear temporary data?</h3>
            <p class="mt-2 text-xs text-gray-600">
                This cleans out expired background data to keep the portal running smoothly. No student accounts, ID applications, messages, or uploaded files will be affected.
            </p>
            <ul class="mt-3 list-disc space-y-1 pl-5 text-xs text-gray-700">
                <li>Expired login sessions (older than 7 days)</li>
                <li>Expired password reset tokens (older than 24 hours)</li>
                <li>Finished queue job history (older than 7 days)</li>
                <li>Old temporary photos, PDFs &amp; archives</li>
            </ul>
            <div class="mt-5 flex items-center justify-end gap-2">
                <button
                    type="button"
                    @click="open = false"
                    class="rounded-lg bg-white px-4 py-2 text-xs font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50"
                >
                    Cancel
                </button>
                <form method="POST" action="{{ route('admin.data.upkeep') }}">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-lg bg-cvsu-green px-4 py-2 text-xs font-semibold text-white hover:bg-cvsu-green-dark"
                    >
                        Confirm &amp; Clear
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.portal>
