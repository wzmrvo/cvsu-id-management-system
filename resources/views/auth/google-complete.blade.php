<x-layouts.auth title="Complete Google sign-up">
    <h1 class="text-2xl font-semibold tracking-tight">Complete your CvSU account</h1>
    <p class="mt-1 text-sm text-gray-500">Signed in with Google as <strong>{{ $pending['email'] }}</strong>.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('auth.google.complete.store') }}" class="mt-6 space-y-4" x-data="{ role: '{{ old('account_type', 'student') }}' }">
        @csrf
        <div class="grid grid-cols-2 gap-2">
            <label class="cursor-pointer rounded-xl border p-3 text-center text-xs font-semibold transition"
                   :class="role === 'student' ? 'border-cvsu-green bg-cvsu-green-50 text-cvsu-green-dark' : 'border-gray-200 text-gray-700'">
                <input type="radio" name="account_type" value="student" x-model="role" class="sr-only">
                CvSU Student
            </label>
            <label class="cursor-pointer rounded-xl border p-3 text-center text-xs font-semibold transition"
                   :class="role === 'staff' ? 'border-cvsu-green bg-cvsu-green-50 text-cvsu-green-dark' : 'border-gray-200 text-gray-700'">
                <input type="radio" name="account_type" value="staff" x-model="role" class="sr-only">
                Registrar / Staff
            </label>
        </div>

        <template x-if="role === 'student'">
            <div class="space-y-4">
                <x-ui.field label="Student number *" name="student_number" inputmode="numeric" placeholder="Enter your student number" :value="old('student_number')" required />
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-700">Student type</label>
                    <select name="student_type_code" class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                        @foreach ($studentTypes as $type)
                            <option value="{{ $type->code }}">{{ $type->label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </template>

        <template x-if="role === 'staff'">
            <div>
                <x-ui.field label="Employee ID *" name="employee_id" placeholder="Enter your employee ID" :value="old('employee_id')" required />
            </div>
        </template>

        <label class="flex items-start gap-2 text-xs text-gray-700">
            <input type="checkbox" name="accept_legal_policies" value="1" required class="mt-0.5 h-4 w-4 rounded border-gray-300 text-cvsu-green">
            <span>I have read and agree to the <a href="{{ route('legal.privacy') }}" target="_blank" class="font-semibold text-cvsu-green hover:underline">Privacy Policy</a> and <a href="{{ route('legal.terms') }}" target="_blank" class="font-semibold text-cvsu-green hover:underline">Terms &amp; Conditions</a>.</span>
        </label>

        <x-ui.button type="submit" class="w-full" busy>Finish setup</x-ui.button>
    </form>
</x-layouts.auth>
