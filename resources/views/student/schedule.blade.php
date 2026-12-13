<x-layouts.portal role="student" active="schedule" title="Claiming schedule">
<div x-data="{ rescheduleOpen: false }">
    <x-ui.page-header title="Your claiming appointment" subtitle="Bring your slip or reference number when you claim your ID." :crumbs="[['Dashboard', route('student.dashboard')], ['Claiming schedule', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    @if (! $schedule)
        <x-ui.card>
            <x-ui.empty-state icon="calendar" title="No active claiming schedule" text="Submit an application and wait for Registrar approval to receive your official claiming reference and QR code.">
                <x-ui.button href="{{ route('student.application') }}">Go to ID application</x-ui.button>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        @php
            $isMissed = $application?->status?->value === 'missed' || $schedule->status->value === 'missed';
            $isConfirmed = $schedule->reference_no !== null && $schedule->status->value === 'scheduled';
        @endphp

        @if ($isMissed)
            <x-ui.alert variant="warning" class="mb-6" title="You missed your claiming schedule">Your previous QR code was revoked. Choose a new slot below to reschedule.</x-ui.alert>
        @elseif ($schedule->status->value === 'provisional_hold')
            <x-ui.alert variant="info" class="mb-6" title="Provisional slot hold">Your slot ({{ $schedule->claimingSlot->slot_date }} · {{ $schedule->claimingSlot->label }}) is reserved while the Registrar reviews your application. Your QR code and PDF slip will be issued once approved.</x-ui.alert>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">
            <x-ui.card class="lg:col-span-2">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
                    <div class="flex-1 space-y-4">
                        <x-ui.badge :status="$isMissed ? 'missed' : ($isConfirmed ? 'scheduled' : 'review')" />
                        <div>
                            <p class="text-xl font-semibold tracking-tight text-cvsu-green">{{ \Carbon\Carbon::parse($schedule->claimingSlot->slot_date)->format('F j, Y') }}</p>
                            <p class="text-sm text-gray-500">{{ $schedule->claimingSlot->label }} Session · {{ $schedule->claimingSlot->starts_at }} – {{ $schedule->claimingSlot->ends_at }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Claiming reference</p>
                            <p class="font-mono text-lg font-semibold">{{ $schedule->reference_no ?? 'Issued upon approval' }}</p>
                        </div>
                        <div class="flex items-start gap-2 text-sm text-gray-600">
                            <x-ui.icon name="pin" class="mt-0.5 h-4 w-4 text-cvsu-green" />
                            <p>{{ $location }}</p>
                        </div>
                    </div>
                    @if ($qrSvg)
                        <div class="mx-auto rounded-xl border border-gray-200 bg-white p-2">{!! $qrSvg !!}</div>
                    @endif
                </div>

                <div class="mt-5 flex flex-wrap gap-3 border-t border-gray-100 pt-4">
                    @if ($isConfirmed)
                        <x-ui.button href="{{ route('student.schedule.slip', $schedule) }}">
                            <x-ui.icon name="download" /> Download PDF slip
                        </x-ui.button>
                    @endif
                    @if ($isConfirmed || $isMissed)
                        <x-ui.button variant="outline" x-on:click="rescheduleOpen = true">
                            <x-ui.icon name="rotate" /> Request reschedule
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card title="Before you claim">
                <ul class="space-y-3 text-sm">
                    @foreach(['Bring your claiming slip (PDF or printed)', 'Wear your CvSU uniform', 'Bring a valid ID for verification', 'Arrive within your AM/PM session', 'You will sign on the signature device at the desk'] as $item)
                        <li class="flex gap-3"><x-ui.icon name="check" class="mt-0.5 h-4 w-4 text-cvsu-green" />{{ $item }}</li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>

        @if ($isConfirmed || $isMissed)
            <div x-show="rescheduleOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" role="dialog" aria-modal="true">
                <div class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <h2 class="text-lg font-semibold text-cvsu-ink">Choose a new claiming slot</h2>
                        <button type="button" x-on:click="rescheduleOpen = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100">&times;</button>
                    </div>
                    <form method="POST" action="{{ route('student.schedule.reschedule') }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="resched-slot" class="mb-1.5 block text-sm font-medium text-gray-700">Available Claiming Slots *</label>
                            <select id="resched-slot" name="claiming_slot_id" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-cvsu-green focus:outline-none" required>
                                @foreach ($availableSlots as $slot)
                                    <option value="{{ $slot->id }}">{{ $slot->slot_date }} · {{ $slot->label }} ({{ $slot->remainingCapacity() }}/{{ $slot->capacity }} left)</option>
                                @endforeach
                            </select>
                        </div>
                        <x-ui.field label="Reason for reschedule (optional)" name="reason" placeholder="e.g., Emergency, Class conflict, Illness" />
                        <div class="flex justify-end gap-2">
                            <x-ui.button type="button" variant="outline" x-on:click="rescheduleOpen = false">Cancel</x-ui.button>
                            <x-ui.button type="submit">Confirm reschedule</x-ui.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
</div>
</x-layouts.portal>
