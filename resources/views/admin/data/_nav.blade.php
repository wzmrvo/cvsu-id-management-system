@props(['tab' => 'overview'])

@if (app()->isProduction() && ! config('data_management.allow_destructive_in_production'))
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
        <strong class="font-semibold">Production safeguard active:</strong>
        Permanent deletion is locked unless <code>ALLOW_DATA_HARD_DELETE=true</code> and <code>ALLOW_DESTRUCTIVE_IN_PRODUCTION=true</code> are explicitly set in environment variables.
    </div>
@endif

<div class="mb-6 flex flex-wrap gap-2 border-b border-gray-200 pb-3">
    @foreach ([
        'overview' => ['Overview', route('admin.data.overview')],
        'rollover' => ['Academic year rollover', route('admin.data.rollover')],
        'trash' => ['Trash', route('admin.data.trash')],
        'activity' => ['Activity log', route('admin.data.activity')],
        'history' => ['History', route('admin.data.history')],
        'settings' => ['Settings', route('admin.data.settings')],
    ] as $key => [$label, $href])
        <a
            href="{{ $href }}"
            class="inline-flex min-h-[40px] items-center rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $tab === $key ? 'bg-cvsu-green text-white shadow-sm' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50' }}"
        >
            {{ $label }}
        </a>
    @endforeach
</div>
