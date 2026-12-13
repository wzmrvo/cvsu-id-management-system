<x-layouts.auth title="Create account">
<div x-data="{
        roleModalOpen: {{ $errors->any() || session('staff_pending') ? 'false' : 'true' }},
        accountType: '{{ old('account_type', 'student') }}',
        selectRole(type) {
            this.accountType = type;
            this.roleModalOpen = false;
        }
    }">

    @if (session('staff_pending'))
        <div class="space-y-4 py-2 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                <x-ui.icon name="clock" class="h-6 w-6" />
            </div>
            <h2 class="text-xl font-semibold text-cvsu-ink">Pending Administrator Approval</h2>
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
        <div>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight" x-text="accountType === 'student' ? 'Create your student account' : 'Request Registrar Staff account'"></h1>
                    <p class="mt-1 text-sm text-gray-500" x-text="accountType === 'student'
                        ? 'Sign up with your @cvsu.edu.ph email and student number — your CvSU record verifies automatically.'
                        : 'Staff accounts require System Administrator approval before you can access the Registrar portal.'"></p>
                </div>
                <button type="button" x-on:click="roleModalOpen = true"
                    class="shrink-0 rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-100">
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

                <div x-show="accountType === 'student'">
                    <x-ui.field label="Student number *" name="student_number" value="{{ old('student_number') }}" placeholder="202406340" hint="Matches your official CvSU student record." />
                </div>
                <div x-show="accountType === 'staff'" x-cloak>
                    <x-ui.field label="Employee / Staff ID *" name="employee_id" value="{{ old('employee_id') }}" placeholder="EMP-2026-014" hint="Issued by CvSU Human Resources / Registrar." />
                </div>

                <x-ui.field label="Full name *" name="name" value="{{ old('name') }}" placeholder="Loraine R. Peliña" required />
                <x-ui.field label="CvSU email address *" name="email" type="email" value="{{ old('email') }}" placeholder="name@cvsu.edu.ph" hint="Must use your official @cvsu.edu.ph email." required />
                <x-ui.field label="Password *" name="password" type="password" hint="At least 8 characters." required />
                <x-ui.field label="Confirm password *" name="password_confirmation" type="password" required />

                <label class="flex items-start gap-2 text-xs text-gray-600">
                    <input type="checkbox" name="agreed" value="1" @checked(old('agreed')) class="mt-0.5 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green" required>
                    I agree to the Terms of Use and the Data Privacy Notice of Cavite State University.
                </label>

                <x-ui.button type="submit" class="w-full" x-text="accountType === 'student' ? 'Create student account' : 'Submit staff account for admin approval'" busy></x-ui.button>
            </form>
            <p class="mt-6 text-center text-sm text-gray-600">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-cvsu-green hover:underline">Sign in</a></p>
        </div>

        {{-- Role Selection Modal --}}
        <div x-show="roleModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="role-modal-title">
            <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-cvsu-green">Account Type</p>
                <h2 id="role-modal-title" class="mt-1 text-xl font-semibold text-cvsu-ink">Who is creating this account?</h2>
                <p class="mt-1 text-sm text-gray-500">Choose your role so we can apply the right verification step.</p>

                <div class="mt-5 space-y-3">
                    <button type="button" x-on:click="selectRole('student')"
                        class="flex w-full items-start gap-3.5 rounded-xl border-2 p-4 text-left transition hover:border-cvsu-green hover:bg-cvsu-green-50/40"
                        :class="accountType === 'student' ? 'border-cvsu-green bg-cvsu-green-50/50' : 'border-gray-200'">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-cvsu-green-50 text-cvsu-green">
                            <x-ui.icon name="user" class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="font-semibold text-cvsu-ink">CvSU Student</p>
                            <p class="mt-0.5 text-xs text-gray-500">For ID applications &amp; lost ID replacement using your <span class="font-medium">@cvsu.edu.ph</span> email and student number.</p>
                        </div>
                    </button>

                    <button type="button" x-on:click="selectRole('staff')"
                        class="flex w-full items-start gap-3.5 rounded-xl border-2 p-4 text-left transition hover:border-cvsu-green hover:bg-cvsu-green-50/40"
                        :class="accountType === 'staff' ? 'border-cvsu-green bg-cvsu-green-50/50' : 'border-gray-200'">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                            <x-ui.icon name="shield" class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="font-semibold text-cvsu-ink">Registrar / ID Personnel</p>
                            <p class="mt-0.5 text-xs text-gray-500">For staff reviewing IDs and managing claiming. Requires <span class="font-medium">Admin approval</span> before activation.</p>
                        </div>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
</x-layouts.auth>
