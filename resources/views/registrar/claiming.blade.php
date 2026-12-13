<x-layouts.portal role="registrar" active="claiming" title="Claiming day">
    <x-ui.page-header title="Claiming day" subtitle="Look up a student by claiming reference number (read-only lookup)." :crumbs="[['Registrar workspace', route('registrar.overview')], ['Claiming day', null]]">
        <x-slot:actions>
            <x-ui.button variant="outline" size="sm" href="{{ route('registrar.claiming-calendar') }}">
                <x-ui.icon name="calendar" class="h-4 w-4" /> Manage claiming calendar
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.card class="mb-6">
        <form method="GET" action="{{ route('registrar.claiming') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-0 flex-1">
                <x-ui.field label="Claiming reference number" name="ref" value="{{ request('ref') }}" placeholder="CVSU-261213-001" autofocus />
            </div>
            <x-ui.button type="submit" busy><x-ui.icon name="search" /> Find student</x-ui.button>
        </form>
    </x-ui.card>

    @if ($lookup)
        <x-ui.card title="Lookup result">
            <x-ui.alert :variant="$lookup['valid'] ? 'info' : 'danger'" class="mb-4">{{ $lookup['message'] }}</x-ui.alert>
            @if ($lookup['schedule'])
                @php
                    $sched = $lookup['schedule'];
                    $app = $sched->application;
                @endphp
                <dl class="grid gap-3 text-sm sm:grid-cols-3">
                    <div><dt class="text-xs text-gray-500">Student</dt><dd class="font-semibold">{{ $app->first_name }} {{ $app->last_name }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Student Number</dt><dd class="font-mono">{{ $app->student_number }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Program</dt><dd>{{ $app->program }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Slot</dt><dd>{{ $sched->claimingSlot->slot_date }} · {{ $sched->claimingSlot->label }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Application Status</dt><dd class="font-medium">{{ ucfirst($app->status->value) }}</dd></div>
                </dl>
            @endif
        </x-ui.card>
    @else
        <x-ui.card>
            <x-ui.empty-state icon="qr" title="Find a student by their claiming reference" text="Scanning or typing a reference only looks up the record and never changes status automatically." />
        </x-ui.card>
    @endif
</x-layouts.portal>
