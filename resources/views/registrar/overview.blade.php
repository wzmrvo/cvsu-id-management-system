<x-layouts.portal role="registrar" active="overview" title="Registrar overview">
    <x-ui.page-header title="Overview" subtitle="Verification, scheduling and ID releases at a glance." :crumbs="[['Registrar workspace', null], ['Overview', null]]">
        <x-slot:actions><x-ui.button href="{{ route('registrar.verification') }}">Start first verification <x-ui.icon name="arrow-right" /></x-ui.button></x-slot:actions>
    </x-ui.page-header>

    <x-ui.alert variant="warning" class="mb-6">
        <strong>Card-material responsibility:</strong> Your role is sensitive. Check the student's enrollment status before approving or printing. Cards use expensive materials—do not print for graduated, stopped, or ineligible students without a recorded reason.
    </x-ui.alert>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat label="Pending verification" :value="(string) $pendingCount" hint="Waiting for review" icon="file" />
        <x-ui.stat label="Scheduled claims" :value="(string) $scheduledCount" hint="Approved & issued QR" icon="check" />
        <x-ui.stat label="Claimed IDs" :value="(string) $claimedCount" hint="IDs released" icon="shield" />
        <x-ui.stat label="Missed schedules" :value="(string) $missedCount" hint="Awaiting reschedule" icon="calendar" />
    </div>

    <x-ui.card title="Verification queue" flush>
        <x-slot:actions><a href="{{ route('registrar.verification') }}" class="text-xs font-semibold text-cvsu-green hover:underline">View all</a></x-slot:actions>
        @if ($recentQueue->isEmpty())
            <div class="p-6"><x-ui.empty-state icon="check" title="Queue is clear" text="No pending applications are waiting for first verification." /></div>
        @else
            <x-ui.table :headers="['Student', 'Program', 'Type', 'Date submitted', 'Status', '']">
                @foreach ($recentQueue as $app)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $app->first_name }} {{ $app->last_name }}</p>
                            <p class="font-mono text-xs text-gray-500">{{ $app->student_number }}</p>
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $app->program }}</td>
                        <td class="px-4 py-3 text-xs">{{ $app->type->value === 'replacement' ? 'Lost ID' : 'New ID' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $app->submitted_at?->format('M j, Y · g:i A') ?? '—' }}</td>
                        <td class="px-4 py-3"><x-ui.badge :status="$app->status->value === 'needs_correction' ? 'correction' : 'review'" /></td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('registrar.verification.review', ['application' => $app->public_id]) }}" class="font-semibold text-cvsu-green hover:underline">Review</a>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</x-layouts.portal>
