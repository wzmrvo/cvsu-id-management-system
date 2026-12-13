<x-layouts.portal role="registrar" active="noshows" title="No-shows & reschedules">
    <x-ui.page-header title="No-shows and reschedules" subtitle="Students who missed their claiming slot and their rescheduled appointments." :crumbs="[['Registrar workspace', route('registrar.overview')], ['No-shows & reschedules', null]]" />

    <x-ui.alert variant="info" class="mb-6">When a student is marked as missed, their old QR reference is revoked. Rescheduling within the configured limit issues a new claiming slip and QR code.</x-ui.alert>

    <x-ui.card title="Missed claiming schedules" flush>
        @if ($missedSchedules->isEmpty())
            <div class="p-6"><x-ui.empty-state icon="check" title="No missed schedules" text="Students who miss their scheduled claiming slot will appear here." /></div>
        @else
            <x-ui.table :headers="['Student', 'Reference', 'Slot', 'Status', 'Revoked at']">
                @foreach ($missedSchedules as $sched)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $sched->application->first_name }} {{ $sched->application->last_name }}</p>
                            <p class="font-mono text-xs text-gray-500">{{ $sched->application->student_number }}</p>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $sched->reference_no ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $sched->claimingSlot->slot_date }} · {{ $sched->claimingSlot->label }}</td>
                        <td class="px-4 py-3"><x-ui.badge status="missed" /></td>
                        <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $sched->revoked_at?->format('M j, Y · g:i A') ?? '—' }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
            <div class="p-4">{{ $missedSchedules->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.portal>
