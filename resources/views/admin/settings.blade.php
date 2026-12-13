<x-layouts.portal role="admin" active="settings" title="Settings">
    <x-ui.page-header title="System settings" subtitle="Configure claiming limits, COR requirement, and the Registrar signatory printed on the ID." :crumbs="[['System administration', route('admin.dashboard')], ['Settings', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="grid max-w-4xl gap-6">
        @csrf
        <x-ui.card title="Claiming slot capacity &amp; rules">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.field label="AM slot capacity (per day)" name="am_limit" type="number" :value="$slotCapacity['am_limit'] ?? 60" required />
                <x-ui.field label="PM slot capacity (per day)" name="pm_limit" type="number" :value="$slotCapacity['pm_limit'] ?? 60" required />
                <x-ui.field label="Reschedule limit" name="reschedule_limit" type="number" :value="\App\Models\Setting::getValue('reschedule_limit', ['value' => 1])['value'] ?? 1" required />
            </div>
            <label class="mt-4 flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="cor_required" value="1" @checked($corRequired['enabled'] ?? false) class="h-4 w-4 rounded border-gray-300 text-cvsu-green">
                Require Certificate of Registration (COR) upload for New ID applications
            </label>
        </x-ui.card>

        <x-ui.card title="University Registrar signatory (ID Back Layout)">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field label="Signatory full name *" name="signatory_name" :value="$signatory['name'] ?? 'EDWINA O. RODEROS, RPm'" required />
                <x-ui.field label="Official title *" name="signatory_title" :value="$signatory['title'] ?? 'University Registrar'" required />
            </div>
            @if ($activeTemplate)
                <p class="mt-3 text-xs text-gray-500">Active card template: <strong>{{ $activeTemplate->name }}</strong> (v{{ $activeTemplate->version }} · {{ $activeTemplate->official_confirmed ? 'Official Confirmed' : 'Unconfirmed Baseline' }})</p>
            @endif
        </x-ui.card>

        <div><x-ui.button type="submit" busy>Save settings</x-ui.button></div>
    </form>

    <div class="mt-6 max-w-5xl space-y-6">
        <x-ui.card title="Monthly Claiming Calendar &amp; Date Availability Editor">
            <x-ui.calendar-editor :slots="$slots" :action="route('admin.claiming-calendar.date')" />
        </x-ui.card>
    </div>
</x-layouts.portal>
