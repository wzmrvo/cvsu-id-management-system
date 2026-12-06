@php
    $state = request('state', 'review');
    $steps = ['Submitted', 'First verification', 'Approved', 'Claiming scheduled', 'Claimed'];
    $states = [
        'new' => ['current' => 0, 'badge' => 'draft', 'title' => 'Start your ID application', 'text' => 'Complete your student & guardian details, upload your 1x1 photo and e-signature, and pick a claiming slot.', 'cta' => ['Apply for Student ID', '/student/application']],
        'review' => ['current' => 2, 'badge' => 'review', 'title' => 'Your application is being reviewed', 'text' => 'The registrar is checking your details, photo, and signature. Nothing to do right now—we will notify you of the result.', 'cta' => ['View Application Status', '/student/status']],
        'correction' => ['current' => 2, 'badge' => 'correction', 'title' => 'A correction is needed', 'text' => 'The registrar asked you to replace your photo. Update it and resubmit to continue.', 'cta' => ['Fix & Resubmit Application', '/student/status?state=correction']],
        'approved' => ['current' => 4, 'badge' => 'approved', 'title' => 'Approved for your selected claiming slot', 'text' => 'Keep your scheduled claiming date (60 AM / 60 PM daily limit). Download your claiming slip before claiming day.', 'cta' => ['Open Claiming Slip', '/student/schedule']],
        'scheduled' => ['current' => 4, 'badge' => 'scheduled', 'title' => 'Your claiming schedule is confirmed', 'text' => 'Download your claiming slip and bring it on your scheduled AM or PM session.', 'cta' => ['Open Claiming Slip', '/student/schedule']],
        'claimed' => ['current' => 6, 'badge' => 'claimed', 'title' => 'You have claimed your ID', 'text' => 'Your student ID has been released. Keep it safe.', 'cta' => ['View Application History', '/student/status']],
    ];
    $s = $states[$state] ?? $states['review'];
@endphp
<x-layouts.portal role="student" active="dashboard" title="Dashboard">
    <x-ui.page-header title="Good day, Loraine." subtitle="Manage your CvSU Student ID application, replacement, and claiming schedule.">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-1 text-xs">
                <span class="text-gray-400">Prototype view:</span>
                @foreach(['new' => 'New', 'review' => 'In review', 'correction' => 'Correction', 'approved' => 'Approved', 'scheduled' => 'Scheduled', 'claimed' => 'Claimed'] as $k => $l)
                    <a href="{{ url('/student/dashboard?state=' . $k) }}" @class(['rounded-full px-2.5 py-1 font-medium', 'bg-cvsu-green text-white' => $state === $k, 'bg-white text-gray-600 ring-1 ring-gray-200 hover:bg-gray-50' => $state !== $k])>{{ $l }}</a>
                @endforeach
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Large Quick Action Buttons (clear purpose at a glance) --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <a href="{{ url('/student/application') }}" class="cvsu-card-hover group flex items-center gap-4 rounded-2xl border-2 border-cvsu-green bg-cvsu-green px-5 py-5 text-white shadow-sm">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white">
                <x-ui.icon name="file" class="h-6 w-6" />
            </span>
            <div class="min-w-0">
                <p class="text-base font-bold leading-snug">Apply / Replace ID</p>
                <p class="mt-0.5 text-xs text-white/85">New Student ID or Lost ID Affidavit</p>
            </div>
        </a>
        <a href="{{ url('/student/status') }}" class="cvsu-card-hover group flex items-center gap-4 rounded-2xl border-2 border-gray-200 bg-white px-5 py-5 text-cvsu-ink shadow-xs hover:border-cvsu-green">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-cvsu-green-50 text-cvsu-green">
                <x-ui.icon name="clipboard" class="h-6 w-6" />
            </span>
            <div class="min-w-0">
                <p class="text-base font-bold leading-snug">Track Application</p>
                <p class="mt-0.5 text-xs text-gray-500">Check verification &amp; approval status</p>
            </div>
        </a>
        <a href="{{ url('/student/schedule') }}" class="cvsu-card-hover group flex items-center gap-4 rounded-2xl border-2 border-gray-200 bg-white px-5 py-5 text-cvsu-ink shadow-xs hover:border-cvsu-green">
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
            <a href="{{ url($s['cta'][1]) }}" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-cvsu-green px-6 py-3.5 text-base font-semibold text-white shadow-xs transition hover:bg-cvsu-green-dark">
                {{ $s['cta'][0] }} <x-ui.icon name="arrow-right" class="h-5 w-5" />
            </a>
        </section>
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Student number</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-cvsu-green">202406340</p>
            <p class="mt-1 text-xs font-medium text-cvsu-ink">Loraine R. Peliña</p>
            <p class="mt-1 text-xs text-gray-500">Bachelor of Science in Information Technology</p>
            <p class="mt-1 text-xs text-gray-500">Main Campus · Indang, Cavite</p>
        </section>
    </div>

    <x-ui.card title="Application progress" class="mb-6">
        <div class="hidden sm:block"><x-ui.stepper :steps="$steps" :current="$s['current']" /></div>
        <div class="sm:hidden"><x-ui.stepper :steps="$steps" :current="$s['current']" vertical /></div>
    </x-ui.card>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Recent activity">
            <x-ui.timeline :items="[
                ['Application submitted', 'CVSU-ID-2026-00418', 'Nov 19, 2026 · 9:42 AM', 'done'],
                ['First verification started', 'Assigned to the registrar', 'Nov 19, 2026 · 9:50 AM', 'current'],
            ]" />
        </x-ui.card>
        <x-ui.card title="Before you apply">
            <ol class="space-y-4 text-sm">
                @foreach([
                    ['Automatic CvSU record check','No Proof of Enrollment needed for New ID—your @cvsu.edu.ph account & student number match your official CvSU record.'],
                    ['Lost ID replacement only','If you lost your ID, prepare a clear scan/photo of your notarized Affidavit of Loss.'],
                    ['Prepare your 1x1 photo & signature','CvSU uniform, plain white background, plus a clear uploaded or drawn signature.']
                ] as $i => [$t, $d])
                    <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-cvsu-green-50 text-xs font-semibold text-cvsu-green">{{ $i + 1 }}</span><div><p class="font-medium">{{ $t }}</p><p class="text-gray-500">{{ $d }}</p></div></li>
                @endforeach
            </ol>
        </x-ui.card>
    </div>
</x-layouts.portal>
