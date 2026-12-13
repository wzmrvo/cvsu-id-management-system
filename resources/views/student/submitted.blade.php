<x-layouts.portal role="student" active="application" title="Application submitted">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-ui.card class="text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-cvsu-green-50 text-cvsu-green">
                <x-ui.icon name="check" class="h-6 w-6" />
            </div>
            <h1 class="mt-4 text-xl font-semibold text-cvsu-ink">Application submitted!</h1>
            <p class="mt-1 text-sm text-gray-500">Your application is now in the Registrar verification queue. Your selected claiming slot is held provisionally until approval.</p>

            @if ($application)
                <dl class="mt-6 grid gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 text-left text-sm sm:grid-cols-2">
                    <div><dt class="text-xs text-gray-500">Application ID</dt><dd class="font-mono font-semibold">{{ $application->public_id }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Student Number</dt><dd class="font-mono font-semibold">{{ $application->student_number }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Application Type</dt><dd class="font-medium">{{ ucfirst($application->type->value) }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Status</dt><dd><x-ui.badge status="review" /></dd></div>
                </dl>
            @endif

            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <x-ui.button href="{{ route('student.status') }}">Track application status</x-ui.button>
                <x-ui.button variant="outline" href="{{ route('student.dashboard') }}">Back to dashboard</x-ui.button>
            </div>
        </x-ui.card>
    </div>
</x-layouts.portal>
