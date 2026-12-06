<x-layouts.auth title="Create account">
<div x-data="{
        roleModalOpen: true,
        accountType: 'student',
        studentNumber: '',
        fullName: '',
        email: '',
        employeeId: '',
        password: '',
        passwordConfirmation: '',
        agreed: false,
        submittedPending: false,
        error: '',
        selectRole(type) {
            this.accountType = type;
            this.roleModalOpen = false;
            this.error = '';
        },
        submitForm() {
            this.error = '';
            if (!this.fullName.trim() || !this.email.trim()) {
                this.error = 'Please fill in all required fields.';
                return;
            }
            if (!this.email.trim().toLowerCase().endsWith('@cvsu.edu.ph')) {
                this.error = 'Please use your official @cvsu.edu.ph email address.';
                return;
            }
            if (!this.password || this.password.length < 8) {
                this.error = 'Password must be at least 8 characters.';
                return;
            }
            if (this.password !== this.passwordConfirmation) {
                this.error = 'Passwords do not match.';
                return;
            }
            if (!this.agreed) {
                this.error = 'Please agree to the Terms of Use and Data Privacy Notice.';
                return;
            }

            if (this.accountType === 'student') {
                if (!this.studentNumber.trim()) {
                    this.error = 'Please enter your CvSU student number.';
                    return;
                }
                window.location.href = '{{ url('/student/dashboard') }}';
                return;
            }

            try {
                const key = 'cvsu_pending_staff';
                const existing = JSON.parse(localStorage.getItem(key) || '[]');
                existing.unshift({
                    id: 'STF-' + Date.now(),
                    name: this.fullName.trim(),
                    email: this.email.trim(),
                    employee_id: this.employeeId.trim() || 'EMP-NEW',
                    requested_at: new Date().toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }),
                    status: 'pending'
                });
                localStorage.setItem(key, JSON.stringify(existing));
            } catch (e) {}
            this.submittedPending = true;
        }
    }">

    <div x-show="!submittedPending">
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

        <p x-show="error" x-cloak role="alert" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700" x-text="error"></p>

        <form class="mt-6 space-y-4" x-on:submit.prevent="submitForm()">
            <template x-if="accountType === 'student'">
                <x-ui.field label="Student number *" name="student_number" x-model="studentNumber" placeholder="202406340" hint="Matches your official CvSU student record." />
            </template>
            <template x-if="accountType === 'staff'">
                <x-ui.field label="Employee / Staff ID *" name="employee_id" x-model="employeeId" placeholder="EMP-2026-014" hint="Issued by CvSU Human Resources / Registrar." />
            </template>

            <x-ui.field label="Full name *" name="name" x-model="fullName" placeholder="Loraine R. Peliña" />
            <x-ui.field label="CvSU email address *" name="email" type="email" x-model="email" placeholder="loraine.pelina@cvsu.edu.ph" hint="Must end with @cvsu.edu.ph." />
            <x-ui.field label="Password *" name="password" type="password" x-model="password" hint="At least 8 characters." />
            <x-ui.field label="Confirm password *" name="password_confirmation" type="password" x-model="passwordConfirmation" />

            <label class="flex items-start gap-2 text-xs text-gray-600">
                <input type="checkbox" x-model="agreed" class="mt-0.5 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green">
                I agree to the Terms of Use and the Data Privacy Notice of Cavite State University.
            </label>

            <x-ui.button type="submit" class="w-full" x-text="accountType === 'student' ? 'Create student account' : 'Submit staff account for admin approval'"></x-ui.button>
        </form>
        <p class="mt-6 text-center text-sm text-gray-600">Already have an account? <a href="{{ url('/sign-in') }}" class="font-semibold text-cvsu-green hover:underline">Sign in</a></p>
    </div>

    {{-- Pending Admin Approval state for Registrar Staff --}}
    <div x-show="submittedPending" x-cloak class="space-y-4 py-2 text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-700">
            <x-ui.icon name="clock" class="h-6 w-6" />
        </div>
        <h2 class="text-xl font-semibold text-cvsu-ink">Pending Administrator Approval</h2>
        <p class="text-sm text-gray-600">
            Your Registrar / ID Personnel account request for <span class="font-medium text-cvsu-ink" x-text="email"></span> has been sent to the System Administrator for verification.
        </p>
        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-left text-xs text-gray-600">
            <p class="font-semibold text-cvsu-ink">What happens next?</p>
            <p class="mt-1">An Admin can review and approve your request in <span class="font-medium">Admin → User accounts → Staff Approvals</span>. You will be able to sign in once approved.</p>
        </div>
        <div class="flex flex-col gap-2 pt-2 sm:flex-row sm:justify-center">
            <x-ui.button variant="outline" href="{{ url('/sign-in') }}">Back to sign in</x-ui.button>
            <x-ui.button href="{{ url('/admin/users?tab=approvals') }}">Preview in Admin approvals</x-ui.button>
        </div>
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
</div>
</x-layouts.auth>
