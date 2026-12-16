<x-layouts.portal role="admin" active="data" title="Data Management">
    <x-ui.page-header title="Data Management" subtitle="Trash, restore, archive, and storage governance." :crumbs="[['System administration', route('admin.dashboard')], ['Data Management', null]]">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.data.upkeep') }}">
                @csrf
                <x-ui.button type="submit" variant="outline">Run safe upkeep</x-ui.button>
            </form>
        </x-slot:actions>
    </x-ui.page-header>

    @include('admin.data._nav', ['tab' => 'overview'])

    <x-ui.card title="Database storage meter" class="mb-6">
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
</x-layouts.portal>
