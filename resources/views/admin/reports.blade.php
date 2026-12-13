<x-layouts.portal role="admin" active="reports" title="Reports &amp; exports">
    <x-ui.page-header title="Reports &amp; exports" subtitle="Live application, reprint, and spoiled-card counts." :crumbs="[['System administration', route('admin.dashboard')], ['Reports & exports', null]]">
        <x-slot:actions>
            <x-ui.button href="{{ route('admin.reports.export') }}"><x-ui.icon name="download" /> Export CSV (formula-safe)</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Total applications" :value="(string) $totalApplications" hint="All statuses" icon="file" />
        <x-ui.stat label="Reprint requests" :value="(string) $reprintCount" hint="With logged reasons" icon="rotate" />
        <x-ui.stat label="Spoiled cards (waste)" :value="(string) $spoiledCount" hint="Material waste report" icon="alert" />
    </div>
</x-layouts.portal>
