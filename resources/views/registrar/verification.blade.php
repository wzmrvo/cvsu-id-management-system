<x-layouts.portal role="registrar" active="verification" title="First verification">
    <x-ui.page-header title="First verification" subtitle="Review New ID and Lost ID (Affidavit of Loss) applications from the database." :crumbs="[['Registrar workspace', route('registrar.overview')], ['First verification', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif

    <x-ui.card flush>
        <div class="flex flex-wrap gap-2 border-b border-gray-100 px-4 pt-3">
            <a href="{{ route('registrar.verification') }}" @class(['px-3 py-2.5 text-xs sm:text-sm transition', 'border-b-2 border-cvsu-green text-cvsu-green font-semibold' => !request('type'), 'text-gray-500 hover:text-cvsu-ink' => request('type')])>All Pending</a>
            <a href="{{ route('registrar.verification', ['type' => 'new']) }}" @class(['px-3 py-2.5 text-xs sm:text-sm transition', 'border-b-2 border-cvsu-green text-cvsu-green font-semibold' => request('type') === 'new', 'text-gray-500 hover:text-cvsu-ink' => request('type') !== 'new'])>New ID</a>
            <a href="{{ route('registrar.verification', ['type' => 'replacement']) }}" @class(['px-3 py-2.5 text-xs sm:text-sm transition', 'border-b-2 border-cvsu-green text-cvsu-green font-semibold' => request('type') === 'replacement', 'text-gray-500 hover:text-cvsu-ink' => request('type') !== 'replacement'])>Lost ID · Affidavit of Loss</a>
        </div>

        <form method="GET" action="{{ route('registrar.verification') }}" class="flex flex-wrap items-center gap-3 border-b border-gray-100 p-4">
            @if (request('type'))<input type="hidden" name="type" value="{{ request('type') }}">@endif
            <div class="relative min-w-0 flex-1">
                <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by name or student number" class="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25">
            </div>
            <x-ui.button type="submit" variant="outline" size="sm">Filter</x-ui.button>
        </form>

        @if ($applications->isEmpty())
            <div class="p-6"><x-ui.empty-state icon="file" title="No applications matching your filter" text="Submitted applications will appear here automatically." /></div>
        @else
            <x-ui.table :headers="['Student number', 'Student name', 'Type', 'Program', 'Date submitted', 'Status', 'Action']">
                @foreach ($applications as $app)
                    <tr class="cvsu-row-hover hover:bg-gray-50">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-medium">{{ $app->student_number }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-cvsu-ink">{{ $app->first_name }} {{ $app->last_name }}</p>
                            @if ($app->activeSchedule?->claimingSlot)
                                <p class="text-xs text-gray-500">Hold: {{ $app->activeSchedule->claimingSlot->slot_date }} ({{ $app->activeSchedule->claimingSlot->label }})</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($app->type->value === 'replacement')
                                <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Lost ID · Affidavit</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-cvsu-green-50 px-2.5 py-0.5 text-xs font-medium text-cvsu-green">New ID</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $app->program }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $app->submitted_at?->format('M j, Y · g:i A') ?? '—' }}</td>
                        <td class="px-4 py-3"><x-ui.badge :status="$app->status->value === 'needs_correction' ? 'correction' : 'review'" /></td>
                        <td class="px-4 py-3 text-right">
                            <x-ui.button size="sm" variant="outline" href="{{ route('registrar.verification.review', ['application' => $app->public_id]) }}">Review</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            <div class="p-4">{{ $applications->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.portal>
