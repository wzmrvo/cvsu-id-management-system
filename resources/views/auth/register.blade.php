<x-layouts.auth title="Create account">
<div x-data="{
        accountSelected: {{ $errors->any() || old('account_type') ? 'true' : 'false' }},
        accountType: '{{ old('account_type', 'student') }}',
        studentTypeCode: '{{ old('student_type_code', 'new_freshman') }}',
        selectRole(type) {
            this.accountType = type;
            this.accountSelected = true;
        }
    }">

    @if (session('staff_pending'))
        <div class="space-y-4 py-2 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                <x-ui.icon name="clock" class="h-6 w-6" />
            </div>
            <h1 class="text-xl font-semibold text-cvsu-ink">Pending Administrator Approval</h1>
            <p class="text-sm text-gray-600">
                Your Registrar / ID Personnel account request for <span class="font-medium text-cvsu-ink">{{ session('staff_pending') }}</span> has been sent to the System Administrator for verification.
            </p>
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-left text-xs text-gray-600">
                <p class="font-semibold text-cvsu-ink">What happens next?</p>
                <p class="mt-1">Once an Administrator approves your request in <span class="font-medium">Admin → User accounts → Staff Approvals</span>, you will be able to sign in.</p>
            </div>
            <div class="pt-2">
                <x-ui.button variant="outline" href="{{ route('login') }}">Back to sign in</x-ui.button>
            </div>
        </div>
    @else
        {{-- Step 1: Choose your account type (inline, no modal overlay) --}}
        <div x-show="!accountSelected" class="space-y-4">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-cvsu-green">Step 1 of 2</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-cvsu-ink">Choose your account type</h1>
                <p class="mt-1 text-sm text-gray-500">Select how you will use the CvSU Student ID Portal.</p>
            </div>

            <div class="space-y-3 pt-1">
                <button type="button" x-on:click="selectRole('student')"
                    class="flex min-h-[72px] w-full items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white px-4 py-4 text-left shadow-xs transition hover:border-cvsu-green hover:bg-cvsu-green-50/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-cvsu-green">
                    <div class="min-w-0">
                        <p class="text-base font-semibold text-cvsu-ink">CvSU Student</p>
                        <p class="mt-0.5 text-sm text-gray-500">Apply for a new or replacement ID using your @cvsu.edu.ph email and student number.</p>
                    </div>
                    <span class="shrink-0 text-sm font-semibold text-cvsu-green">Select →</span>
                </button>

                <button type="button" x-on:click="selectRole('staff')"
                    class="flex min-h-[72px] w-full items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white px-4 py-4 text-left shadow-xs transition hover:border-cvsu-green hover:bg-cvsu-green-50/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-cvsu-green">
                    <div class="min-w-0">
                        <p class="text-base font-semibold text-cvsu-ink">Registrar / ID Personnel</p>
                        <p class="mt-0.5 text-sm text-gray-500">Staff portal for verification and claiming. Subject to administrator approval.</p>
                    </div>
                    <span class="shrink-0 text-sm font-semibold text-cvsu-green">Select →</span>
                </button>
            </div>

            <p class="pt-2 text-center text-sm text-gray-600">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-cvsu-green hover:underline">Sign in</a></p>
        </div>

        {{-- Step 2: Account details form --}}
        <div x-show="accountSelected" x-cloak>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="mb-2 flex items-center gap-2 sm:hidden">
                        <button type="button" x-on:click="accountSelected = false"
                            class="inline-flex min-h-[36px] items-center gap-1.5 rounded-full border border-gray-200 bg-white px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                            <span x-text="accountType === 'student' ? 'Student' : 'Registrar Staff'"></span> · Change
                        </button>
                    </div>
                    <h1 class="text-2xl font-semibold tracking-tight text-cvsu-ink" x-text="accountType === 'student' ? 'Create your student account' : 'Request Registrar Staff account'"></h1>
                    <p class="mt-1 text-sm text-gray-500" x-text="accountType === 'student'
                        ? 'Sign up with your @cvsu.edu.ph email and student number — your CvSU record verifies automatically.'
                        : 'Staff accounts require System Administrator approval before you can access the Registrar portal.'"></p>
                </div>
                <button type="button" x-on:click="accountSelected = false"
                    class="hidden shrink-0 rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-100 sm:inline-flex">
                    <span x-text="accountType === 'student' ? 'Student' : 'Registrar Staff'"></span> · Change
                </button>
            </div>

            @if ($errors->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700" role="alert">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="mt-6 space-y-4" method="POST" action="{{ route('register.store') }}">
                @csrf
                <input type="hidden" name="account_type" x-bind:value="accountType">

                <div x-show="accountType === 'student'" class="space-y-4">
                    <x-ui.field label="Student number *" name="student_number" value="{{ old('student_number') }}" placeholder="Enter your student number" hint="Digits only, no dashes or spaces." inputmode="numeric" autocomplete="off" />

                    <div>
                        <label for="student_type_code" class="mb-1.5 block text-sm font-medium text-gray-700">Student classification *</label>
                        <select id="student_type_code" name="student_type_code" x-model="studentTypeCode"
                            class="block min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25 sm:text-sm">
                            @foreach ($studentTypes ?? collect() as $opt)
                                <option value="{{ $opt->code }}" @selected(old('student_type_code', 'new_freshman') === $opt->code)>{{ $opt->label }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">Subject to Office of the University Registrar verification.</p>
                    </div>

                    <div x-show="studentTypeCode === 'irregular'" x-cloak>
                        <label for="irregular_reason_code" class="mb-1.5 block text-sm font-medium text-gray-700">Irregular reason *</label>
                        <select id="irregular_reason_code" name="irregular_reason_code"
                            class="block min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25 sm:text-sm">
                            <option value="">Select reason...</option>
                            @foreach ($irregularReasons ?? collect() as $reason)
                                <option value="{{ $reason->code }}" @selected(old('irregular_reason_code') === $reason->code)>{{ $reason->label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div x-show="accountType === 'staff'" x-cloak>
                    <x-ui.field label="Employee / Staff ID *" name="employee_id" value="{{ old('employee_id') }}" placeholder="Enter your employee or staff ID" hint="Issued by CvSU Human Resources / Registrar." autocomplete="off" />
                </div>

                <x-ui.field label="Full name *" name="name" value="{{ old('name') }}" placeholder="Juan M. Dela Cruz" autocomplete="name" required />
                <x-ui.field label="CvSU email address *" name="email" type="email" value="{{ old('email') }}" placeholder="name@cvsu.edu.ph" hint="Must use your official @cvsu.edu.ph email." autocomplete="email" required />
                <x-ui.field label="Password *" name="password" type="password" hint="At least 8 characters." autocomplete="new-password" required />
                <x-ui.field label="Confirm password *" name="password_confirmation" type="password" autocomplete="new-password" required />

                <x-legal.consent-checkbox purpose="account_registration" name="agreed" :required="true" />

                <div x-show="accountType === 'student'">
                    <label class="flex items-start gap-2.5 rounded-lg border border-gray-200 bg-gray-50/70 p-3 text-xs text-gray-700">
                        <input type="checkbox" name="identity_declaration" value="1" @checked(old('identity_declaration')) class="mt-0.5 h-4 w-4 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green">
                        <span>{{ $declarationText ?? \App\Enums\ConsentPurpose::IdentityDeclaration->checkboxText() }} *</span>
                    </label>
                </div>

                <div x-show="accountType === 'staff'" x-cloak>
                    <x-legal.consent-checkbox purpose="acceptable_use" :required="false" />
                </div>

                <x-legal.consent-checkbox purpose="email_notifications" :required="false" />

                <x-ui.button type="submit" class="w-full" x-text="accountType === 'student' ? 'Create student account' : 'Submit staff account for admin approval'" busy></x-ui.button>
            </form>
            <x-auth.google-button />
            <p class="mt-6 text-center text-sm text-gray-600">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-cvsu-green hover:underline">Sign in</a></p>
        </div>
    @endif
</div>
</x-layouts.auth>
