<x-layouts.portal role="admin" active="data" title="Settings · Data Management">
    <x-ui.page-header title="Data Management Settings" subtitle="Configure trash hold periods, batch limits, and storage thresholds." :crumbs="[['System administration', route('admin.dashboard')], ['Data Management', route('admin.data.overview')], ['Settings', null]]" />

    @include('admin.data._nav', ['tab' => 'settings'])

    <x-ui.card title="Retention & safety limits">
        <form method="POST" action="{{ route('admin.data.settings.update') }}" class="space-y-4 max-w-xl">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field label="Trash hold days (general)" name="hold_days" type="number" :value="$holdDays" required />
                <x-ui.field label="Trash hold days (activity log)" name="hold_days_activity_log" type="number" :value="$holdDaysLog" required />
                <x-ui.field label="Database storage limit (MB)" name="db_limit_mb" type="number" :value="$dbLimitMb" required />
                <x-ui.field label="Max batch items" name="max_batch_items" type="number" :value="$maxBatchItems" required />
                <x-ui.field label="Confirmation cooldown (seconds)" name="cooldown_seconds" type="number" :value="$cooldownSeconds" required />
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="auto_purge_enabled" value="1" @checked($autoPurgeEnabled) class="rounded border-gray-300" />
                <span>Enable automatic purge of Trash items older than hold days (requires <code>ALLOW_DATA_HARD_DELETE=true</code>)</span>
            </label>
            <x-ui.button type="submit">Save settings</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.portal>
