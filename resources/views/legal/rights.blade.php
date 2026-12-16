<x-layouts.public title="Your Data Rights">
    <div class="space-y-6">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-xs sm:p-8">
            <h1 class="text-2xl font-bold text-cvsu-ink">Your Data Privacy Rights</h1>
            <p class="mt-2 text-sm text-gray-600">
                Under Republic Act No. 10173 (Data Privacy Act of 2012), you may submit an access request (view a copy of your data), or request correction, erasure/blocking, or raise an objection or complaint.
                If you have an un-claimed ID application (including a scheduled appointment), you can also withdraw/delete it directly from <a href="{{ route('student.status') }}" class="font-semibold text-cvsu-green hover:underline">My application</a> to release your slot and move it to Trash.
                Note that records required for university identity issuance, audit logging, and legal duties may be retained per university policy.
            </p>

            @if (session('status'))
                <x-ui.alert variant="success" class="mt-4">{{ session('status') }}</x-ui.alert>
            @endif
            @if ($errors->any())
                <x-ui.alert variant="danger" class="mt-4">{{ $errors->first() }}</x-ui.alert>
            @endif

            @auth
                <form method="POST" action="{{ route('privacy.requests.store') }}" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="dsr_type" class="mb-1.5 block text-sm font-medium text-gray-700">Request type *</label>
                        <select id="dsr_type" name="type" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            @foreach (\App\Enums\DataSubjectRequestType::cases() as $case)
                                @continue($case === \App\Enums\DataSubjectRequestType::Portability)
                                <option value="{{ $case->value }}">{{ $case->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="dsr_details" class="mb-1.5 block text-sm font-medium text-gray-700">Request details (do not include passwords or sensitive IDs) *</label>
                        <textarea id="dsr_details" name="details" rows="4" maxlength="1000" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" placeholder="Describe what data you want to access, correct, or ask about...">{{ old('details') }}</textarea>
                    </div>
                    <x-ui.button type="submit">Submit data privacy request</x-ui.button>
                </form>

                @if ($myRequests->isNotEmpty())
                    <div class="mt-8 border-t border-gray-100 pt-6">
                        <h2 class="text-sm font-semibold text-cvsu-ink">Your submitted requests</h2>
                        <ul class="mt-3 divide-y divide-gray-100 text-sm">
                            @foreach ($myRequests as $req)
                                <li class="py-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-medium text-cvsu-ink">{{ $req->type->label() }}</span>
                                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-700">{{ $req->status->label() }}</span>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-600">{{ $req->details }}</p>
                                    @if ($req->decision_note)
                                        <p class="mt-1 text-xs text-cvsu-green-dark"><strong>Response:</strong> {{ $req->decision_note }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @else
                <div class="mt-6 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm text-gray-700">
                    <p class="font-semibold text-cvsu-ink">Sign in to submit an online request</p>
                    <p class="mt-1 text-xs text-gray-600">
                        Please <a href="{{ route('login') }}" class="font-semibold text-cvsu-green hover:underline">sign in</a> to submit a tracked privacy request.
                        If you cannot sign in, contact our Data Protection Officer directly:
                        <strong>{{ \App\Models\Setting::getValue('legal.dpo_email', ['value' => 'dpo@cvsu.edu.ph'])['value'] ?? 'dpo@cvsu.edu.ph' }}</strong>.
                    </p>
                </div>
            @endauth
        </div>
    </div>
</x-layouts.public>
