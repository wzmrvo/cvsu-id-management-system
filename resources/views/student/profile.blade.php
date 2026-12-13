<x-layouts.portal role="student" active="profile" title="Profile">
    <x-ui.page-header title="Profile" subtitle="Your authenticated CvSU account record." :crumbs="[['Dashboard', route('student.dashboard')], ['Profile', null]]" />

    <div class="grid max-w-4xl gap-6">
        <x-ui.card title="Official student record">
            <x-slot:actions><span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">Read-only</span></x-slot:actions>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-gray-500">Full name</dt><dd class="font-medium">{{ $user->name }}</dd></div>
                <div><dt class="text-xs text-gray-500">Student number</dt><dd class="font-mono font-medium">{{ $user->student_number ?? '—' }}</dd></div>
                <div><dt class="text-xs text-gray-500">CvSU email address</dt><dd class="font-medium">{{ $user->email }}</dd></div>
                <div><dt class="text-xs text-gray-500">Account status</dt><dd class="font-medium text-cvsu-green">{{ $user->is_active ? 'Active' : 'Inactive' }}</dd></div>
            </dl>
        </x-ui.card>
    </div>
</x-layouts.portal>
