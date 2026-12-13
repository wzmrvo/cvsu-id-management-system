<x-layouts.portal role="registrar" active="claiming_calendar" title="Claiming calendar">
    <x-ui.page-header title="Claiming calendar" subtitle="Open or close claiming slots and set custom event/emergency reason labels." :crumbs="[['Registrar workspace', route('registrar.overview')], ['Claiming day', route('registrar.claiming')], ['Claiming calendar', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif

    <x-ui.card title="Database Claiming Slots" flush>
        @if ($slots->isEmpty())
            <div class="p-6"><x-ui.empty-state icon="calendar" title="No claiming slots seeded yet" text="Run database seeders or create slots to manage daily 60 AM / 60 PM capacity." /></div>
        @else
            <x-ui.table :headers="['Date', 'Session', 'Time', 'Booked / Capacity', 'Status / Reason', 'Action']">
                @foreach ($slots as $slot)
                    <tr class="hover:bg-gray-50">
                        <td class="whitespace-nowrap px-4 py-3 font-medium">{{ $slot->slot_date }}</td>
                        <td class="px-4 py-3 font-semibold">{{ $slot->label }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $slot->starts_at }} – {{ $slot->ends_at }}</td>
                        <td class="px-4 py-3">{{ $slot->booked_count }} / {{ $slot->capacity }}</td>
                        <td class="px-4 py-3">
                            @if ($slot->is_open)
                                <span class="inline-flex rounded-full bg-cvsu-green-50 px-2.5 py-0.5 text-xs font-medium text-cvsu-green">Open</span>
                            @else
                                <span class="inline-flex rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700">Closed · {{ $slot->blocked_reason ?? 'Unavailable' }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('registrar.claiming-slots.toggle', $slot) }}" class="flex items-center gap-2">
                                @csrf
                                <input type="hidden" name="is_open" value="{{ $slot->is_open ? '0' : '1' }}">
                                @if ($slot->is_open)
                                    <input type="text" name="blocked_reason" placeholder="Reason (e.g., CvSU Event)" class="w-40 rounded-lg border border-gray-300 px-2 py-1 text-xs">
                                    <x-ui.button type="submit" size="sm" variant="danger-outline">Block</x-ui.button>
                                @else
                                    <x-ui.button type="submit" size="sm" variant="outline">Re-open</x-ui.button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</x-layouts.portal>
