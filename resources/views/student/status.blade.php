<x-layouts.portal role="student" active="status" title="My application">
    <x-ui.page-header title="My application" subtitle="Track verification progress, review remarks, or resubmit requested corrections." :crumbs="[['Dashboard', route('student.dashboard')], ['My application', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    @if (! $application)
        <x-ui.card>
            <x-ui.empty-state icon="file" title="No ID application found" text="You haven't submitted a student ID application yet.">
                <x-ui.button href="{{ route('student.application') }}">Start ID application</x-ui.button>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        @php
            $latestReview = $application->reviews->sortByDesc('id')->first();
            $badge = match ($application->status->value) {
                'needs_correction' => 'correction',
                'approved' => 'approved',
                'scheduled' => 'scheduled',
                'claimed' => 'claimed',
                'missed' => 'missed',
                'rejected' => 'rejected',
                default => 'review',
            };
        @endphp

        @if ($application->status->value === 'needs_correction')
            <x-ui.alert variant="warning" class="mb-6" title="Correction requested by Registrar">
                {{ $latestReview?->remarks ?? 'Please update the requested document(s) and resubmit.' }}
            </x-ui.alert>
        @elseif ($application->status->value === 'rejected')
            <x-ui.alert variant="danger" class="mb-6" title="Application rejected">
                {{ $latestReview?->remarks ?? 'Contact the Registrar for details.' }}
            </x-ui.alert>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-ui.card title="Submitted details">
                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div><dt class="text-xs text-gray-500">Full name</dt><dd class="font-medium">{{ $application->first_name }} {{ $application->middle_name }} {{ $application->last_name }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Student number</dt><dd class="font-mono font-medium">{{ $application->student_number }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Program</dt><dd class="font-medium">{{ $application->program }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Type</dt><dd class="font-medium">{{ ucfirst($application->type->value) }} @if($application->cashier_or_number) · OR #{{ $application->cashier_or_number }} @endif</dd></div>
                        <div><dt class="text-xs text-gray-500">Sex · Blood Type</dt><dd class="font-medium">{{ $application->sex }} · {{ $application->blood_type }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Guardian</dt><dd class="font-medium">{{ $application->guardian_name }} ({{ $application->guardian_contact }})</dd></div>
                        <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Home address</dt><dd class="font-medium">{{ $application->street_address }}, {{ $application->barangay }}, {{ $application->city_municipality }}, {{ $application->province }}</dd></div>
                    </dl>
                </x-ui.card>

                @if ($application->status->value === 'needs_correction')
                    <x-ui.card title="Resubmit requested correction">
                        <form method="POST" action="{{ route('student.application.resubmit', $application) }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">New 1x1 JPG Photo (if requested)</label>
                                <input type="file" name="photo" accept="image/jpeg" class="block w-full text-sm text-gray-600">
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">New Signature Image (if requested)</label>
                                <input type="file" name="signature_file" accept="image/png,image/jpeg" class="block w-full text-sm text-gray-600">
                            </div>
                            <x-ui.button type="submit">Resubmit for verification</x-ui.button>
                        </form>
                    </x-ui.card>
                @endif
            </div>

            <div class="space-y-6">
                <x-ui.card title="Current status">
                    <x-ui.badge :status="$badge" />
                    <p class="mt-3 text-xs text-gray-500">Submitted: {{ $application->submitted_at?->format('M j, Y · g:i A') ?? '—' }}</p>
                    <p class="mt-1 text-xs text-gray-500">Correction round: {{ $application->correction_round }}</p>
                    @if ($application->activeSchedule?->reference_no)
                        <div class="mt-4">
                            <x-ui.button size="sm" href="{{ route('student.schedule') }}">Open claiming slip</x-ui.button>
                        </div>
                    @endif
                </x-ui.card>

                <x-ui.card title="Uploaded documents">
                    <ul class="space-y-2 text-sm">
                        @foreach ($application->documents->where('state', \App\Enums\DocumentState::Active) as $doc)
                            <li class="flex items-center justify-between gap-2">
                                <span class="truncate text-gray-700">{{ str_replace('_', ' ', ucfirst($doc->type->value)) }}</span>
                                <a href="{{ route('student.documents.show', $doc) }}" target="_blank" class="text-xs font-semibold text-cvsu-green hover:underline">View</a>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            </div>
        </div>
    @endif
</x-layouts.portal>
