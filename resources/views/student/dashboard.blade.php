@php
    $steps = ['Submitted', 'First verification', 'Approved', 'Claiming scheduled', 'Claimed'];
    $statusValue = $application?->status?->value ?? 'new';
    $stepMap = [
        'new' => ['current' => 0, 'badge' => 'draft', 'title' => 'Start your ID application', 'text' => 'Complete your student & guardian details, upload your 1x1 photo and e-signature, and hold a claiming slot.', 'cta' => ['Apply for Student ID', route('student.application')]],
        'draft' => ['current' => 0, 'badge' => 'draft', 'title' => 'Continue your ID application', 'text' => 'Your draft is not submitted yet. Complete and submit it to enter verification.', 'cta' => ['Open Application', route('student.application')]],
        'submitted' => ['current' => 2, 'badge' => 'review', 'title' => 'Your application is being reviewed', 'text' => 'The registrar is checking your details, photo, and signature. Your claiming slot is held provisionally until approval.', 'cta' => ['View Application Status', route('student.status')]],
        'needs_correction' => ['current' => 2, 'badge' => 'correction', 'title' => 'A correction is needed', 'text' => 'The registrar requested a correction. Update the flagged item(s) and resubmit before the deadline.', 'cta' => ['Fix & Resubmit Application', route('student.status')]],
        'approved' => ['current' => 4, 'badge' => 'approved', 'title' => 'Application approved', 'text' => 'Your application has been approved and your claiming reference is being finalized.', 'cta' => ['Open Claiming Schedule', route('student.schedule')]],
        'scheduled' => ['current' => 4, 'badge' => 'scheduled', 'title' => 'Your claiming schedule is confirmed', 'text' => 'Download your claiming slip and bring it on your scheduled AM or PM session.', 'cta' => ['Open Claiming Slip', route('student.schedule')]],
        'missed' => ['current' => 4, 'badge' => 'missed', 'title' => 'You missed your claiming schedule', 'text' => 'Your previous QR reference was revoked. Choose a new claiming slot to continue.', 'cta' => ['Reschedule Claiming', route('student.schedule')]],
        'claimed' => ['current' => 6, 'badge' => 'claimed', 'title' => 'You have claimed your ID', 'text' => 'Your student ID has been released. Keep it safe.', 'cta' => ['View Application History', route('student.status')]],
        'rejected' => ['current' => 2, 'badge' => 'rejected', 'title' => 'Application was rejected', 'text' => 'Review the registrar remarks on your status page and submit a new application if eligible.', 'cta' => ['View Remarks', route('student.status')]],
    ];
    $s = $stepMap[$statusValue] ?? $stepMap['new'];
@endphp
<x-layouts.portal role="student" active="dashboard" title="Dashboard">
    <x-ui.page-header title="Good day, {{ $user->name }}." subtitle="Manage your CvSU Student ID application, replacement, and claiming schedule." />

    {{-- Large Quick Action Buttons --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <a href="{{ route('student.application') }}" class="cvsu-card-hover group flex items-center gap-4 rounded-2xl border-2 border-cvsu-green bg-cvsu-green px-5 py-5 text-white shadow-sm">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white">
                <x-ui.icon name="file" class="h-6 w-6" />
            </span>
            <div class="min-w-0">
                <p class="text-base font-bold leading-snug">Apply / Replace ID</p>
                <p class="mt-0.5 text-xs text-white/85">New Student ID or Lost ID Affidavit</p>
            </div>
        </a>
        <a href="{{ route('student.status') }}" class="cvsu-card-hover group flex items-center gap-4 rounded-2xl border-2 border-gray-200 bg-white px-5 py-5 text-cvsu-ink shadow-xs hover:border-cvsu-green">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-cvsu-green-50 text-cvsu-green">
                <x-ui.icon name="clipboard" class="h-6 w-6" />
            </span>
            <div class="min-w-0">
                <p class="text-base font-bold leading-snug">Track Application</p>
                <p class="mt-0.5 text-xs text-gray-500">Check verification &amp; approval status</p>
            </div>
        </a>
        <a href="{{ route('student.schedule') }}" class="cvsu-card-hover group flex items-center gap-4 rounded-2xl border-2 border-gray-200 bg-white px-5 py-5 text-cvsu-ink shadow-xs hover:border-cvsu-green">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-cvsu-gold-50 text-amber-800">
                <x-ui.icon name="calendar" class="h-6 w-6" />
            </span>
            <div class="min-w-0">
                <p class="text-base font-bold leading-snug">Claiming Schedule</p>
                <p class="mt-0.5 text-xs text-gray-500">View slip, QR code &amp; AM/PM batch</p>
            </div>
        </a>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <section class="rounded-xl border border-gray-200 border-l-4 border-l-cvsu-gold bg-white p-6 shadow-xs lg:col-span-2">
            <div class="flex items-center gap-2"><p class="text-[11px] font-semibold uppercase tracking-wider text-cvsu-green">Your next step</p><x-ui.badge :status="$s['badge']" /></div>
            <h2 class="mt-2 text-xl font-semibold">{{ $s['title'] }}</h2>
            <p class="mt-1 max-w-lg text-sm text-gray-500">{{ $s['text'] }}</p>
            <a href="{{ $s['cta'][1] }}" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-cvsu-green px-6 py-3.5 text-base font-semibold text-white shadow-xs transition hover:bg-cvsu-green-dark">
                {{ $s['cta'][0] }} <x-ui.icon name="arrow-right" class="h-5 w-5" />
            </a>
        </section>
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Student number</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-cvsu-green">{{ $user->student_number ?? 'Not set' }}</p>
            <p class="mt-1 text-xs font-medium text-cvsu-ink">{{ $user->name }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ $application?->program ?? 'Cavite State University' }}</p>
            <p class="mt-1 text-xs text-gray-500">Main Campus · Indang, Cavite</p>
        </section>
    </div>

    <x-ui.card title="Application progress" class="mb-6">
        <div class="hidden sm:block"><x-ui.stepper :steps="$steps" :current="$s['current']" /></div>
        <div class="sm:hidden"><x-ui.stepper :steps="$steps" :current="$s['current']" vertical /></div>
    </x-ui.card>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Recent activity">
            @if ($application)
                <x-ui.timeline :items="[
                    ['Application submitted', 'ID: ' . $application->public_id, $application->submitted_at?->format('M j, Y · g:i A') ?? 'Draft', 'done'],
                    ['Current status: ' . ucfirst(str_replace('_', ' ', $application->status->value)), $application->activeSchedule?->reference_no ?? 'Pending approval', $application->updated_at->format('M j, Y · g:i A'), 'current'],
                ]" />
            @else
                <p class="text-sm text-gray-500">No application submitted yet. Click <strong>Apply / Replace ID</strong> above to begin.</p>
            @endif
        </x-ui.card>
        <x-ui.card title="Before you apply">
            <ol class="space-y-4 text-sm">
                @foreach([
                    ['Automatic CvSU record check','Your @cvsu.edu.ph account & student number match your official CvSU record.'],
                    ['Lost ID replacement only','If you lost your ID, prepare your Affidavit of Loss and Cashier OR number.'],
                    ['Prepare your 1x1 photo & signature','CvSU uniform, plain white background, plus a clear uploaded or drawn signature.']
                ] as $i => [$t, $d])
                    <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-cvsu-green-50 text-xs font-semibold text-cvsu-green">{{ $i + 1 }}</span><div><p class="font-medium">{{ $t }}</p><p class="text-gray-500">{{ $d }}</p></div></li>
                @endforeach
            </ol>
        </x-ui.card>
    </div>
</x-layouts.portal>
