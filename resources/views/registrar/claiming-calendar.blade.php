<x-layouts.portal role="registrar" active="claiming_calendar" title="Claiming calendar">
    <x-ui.page-header title="Claiming calendar" subtitle="Select one or more dates (or use quick weekday selectors) to enable claiming slots or mark dates unavailable in bulk." :crumbs="[['Registrar workspace', route('registrar.overview')], ['Claiming day', route('registrar.claiming')], ['Claiming calendar', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.card title="Monthly Claiming Availability Editor">
        <x-ui.calendar-editor :slots="$slots" :action="route('registrar.claiming-calendar.date')" />
    </x-ui.card>
</x-layouts.portal>
