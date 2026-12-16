<x-layouts.portal role="student" active="profile" title="Profile">
    <x-ui.page-header title="Profile" subtitle="Your authenticated CvSU account record." :crumbs="[['Dashboard', route('student.dashboard')], ['Profile', null]]" />

    <div class="grid max-w-4xl gap-6">
        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        <x-ui.card title="Official student record">
            <x-slot:actions><span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">Read-only</span></x-slot:actions>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-gray-500">Full name</dt><dd class="font-medium">{{ $user->name }}</dd></div>
                <div><dt class="text-xs text-gray-500">Student number</dt><dd class="font-mono font-medium">{{ $user->student_number ?? '—' }}</dd></div>
                <div><dt class="text-xs text-gray-500">CvSU email address</dt><dd class="font-medium">{{ $user->email }}</dd></div>
                <div><dt class="text-xs text-gray-500">Account status</dt><dd class="font-medium text-cvsu-green">{{ $user->is_active ? 'Active' : 'Inactive' }}</dd></div>
                @php
                    $accountSetting = $user->student_number
                        ? \App\Models\StudentAccountSetting::query()->where('student_number', $user->student_number)->first()
                        : null;
                    $typeLabel = $accountSetting?->student_type_code
                        ? (\App\Models\StudentTypeOption::query()->where('group', 'student_type')->where('code', $accountSetting->student_type_code)->value('label') ?? $accountSetting->student_type_code)
                        : '—';
                @endphp
                <div><dt class="text-xs text-gray-500">Student classification</dt><dd class="font-medium">{{ $typeLabel }}</dd></div>
                <div>
                    <dt class="text-xs text-gray-500">Expected graduation year</dt>
                    <dd class="font-medium">
                        {{ $accountSetting?->expected_graduation_year ?? 'TBD' }}
                        <a href="{{ route('student.messages.create', ['category' => 'account']) }}" class="ml-2 text-xs font-semibold text-cvsu-green hover:underline">Ask the ID Office to change</a>
                    </dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card title="My privacy">
            <x-slot:actions>
                <a href="{{ route('legal.rights') }}" class="inline-flex min-h-[44px] items-center rounded-lg border border-cvsu-green bg-cvsu-green-50 px-3.5 py-2 text-xs font-semibold text-cvsu-green-dark hover:bg-cvsu-green hover:text-white">Privacy request</a>
            </x-slot:actions>

            <p class="mb-4 text-sm text-gray-600">
                Manage your consents below or submit an access, correction, or deletion request using <strong>Privacy request</strong>. Withdrawing an optional consent (such as external Gemini tool acknowledgment or optional notifications) does not block your ID application.
                Required consents are needed to process, verify, and print your student ID card.
            </p>

            @if (($consents ?? collect())->isEmpty())
                <p class="text-xs text-gray-500">No consent records recorded yet.</p>
            @else
                <ul class="divide-y divide-gray-100 text-sm">
                    @foreach ($consents as $consent)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p class="font-medium text-cvsu-ink">{{ $consent->purpose->label() }}</p>
                                <p class="text-xs text-gray-500">
                                    Status:
                                    <span class="font-semibold {{ $consent->granted ? 'text-cvsu-green-dark' : 'text-red-700' }}">
                                        {{ $consent->granted ? 'Granted' : 'Withdrawn' }}
                                    </span>
                                    · {{ ($consent->granted_at ?? $consent->withdrawn_at ?? $consent->created_at)?->format('M j, Y g:i A') }}
                                </p>
                            </div>
                            @if ($consent->granted)
                                <form method="POST" action="{{ route('privacy.consents.withdraw') }}">
                                    @csrf
                                    <input type="hidden" name="purpose" value="{{ $consent->purpose->value }}">
                                    <button type="submit" class="rounded-lg border border-gray-300 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                        Withdraw
                                    </button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-account.change-password-card :user="$user" />
    </div>
</x-layouts.portal>
