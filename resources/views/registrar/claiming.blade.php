<x-layouts.portal role="registrar" active="claiming" title="Claiming day">
    <x-ui.page-header title="Claiming day" subtitle="Look up a student by claiming reference number (read-only lookup)." :crumbs="[['Registrar workspace', route('registrar.overview')], ['Claiming day', null]]">
        <x-slot:actions>
            <x-ui.button variant="outline" size="sm" href="{{ route('registrar.claiming-calendar') }}">
                <x-ui.icon name="calendar" class="h-4 w-4" /> Manage claiming calendar
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.card class="mb-6">
        <form method="GET" action="{{ route('registrar.claiming') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-0 flex-1">
                <x-ui.field label="Claiming reference number" name="ref" value="{{ request('ref') }}" placeholder="CVSU-261213-001" autofocus />
            </div>
            <x-ui.button type="submit" busy><x-ui.icon name="search" /> Find student</x-ui.button>
        </form>
    </x-ui.card>

    @if ($lookup)
        <x-ui.card title="Lookup result" class="mb-6">
            <x-ui.alert :variant="$lookup['valid'] ? 'info' : 'danger'" class="mb-4">{{ $lookup['message'] }}</x-ui.alert>
            @if ($lookup['schedule'])
                @php
                    $sched = $lookup['schedule'];
                    $app = $sched->application;
                    $claim = $app->claim;
                    $latestJob = $app->printJobs()->latest('id')->first();
                @endphp
                <dl class="grid gap-3 text-sm sm:grid-cols-3">
                    <div><dt class="text-xs text-gray-500">Student</dt><dd class="font-semibold">{{ $app->first_name }} {{ $app->last_name }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Student Number</dt><dd class="font-mono">{{ $app->student_number }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Program</dt><dd>{{ $app->program }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Slot</dt><dd>{{ $sched->claimingSlot->slot_date }} · {{ $sched->claimingSlot->label }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Application Status</dt><dd class="font-medium">{{ ucfirst($app->status->value) }}</dd></div>
                </dl>

                @if ($lookup['valid'])
                    <div class="mt-6 grid gap-4 border-t border-gray-100 pt-6 lg:grid-cols-2">
                        {{-- Step 1: Second Verification --}}
                        <div class="rounded-xl border border-gray-200 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-cvsu-green">1. Second Verification</p>
                            @if ($claim && $claim->info_check_passed)
                                <p class="mt-2 text-sm font-medium text-cvsu-green">Completed ({{ $claim->second_verification->value }})</p>
                                @if (! $claim->claimed_at)
                                    <div x-data="{ confirmPhoto: false }" class="mt-3 border-t border-gray-100 pt-3">
                                        <form x-ref="photoForm" method="POST" action="{{ route('registrar.verification.replace-photo', $app) }}" enctype="multipart/form-data" class="space-y-2">
                                            @csrf
                                            <x-ui.file-upload
                                                name="photo"
                                                label="Upload / Update Desk Photo"
                                                hint="JPG or PNG · Max 5 MB"
                                                accept="image/jpeg,image/png"
                                            />
                                            <x-ui.button type="button" size="sm" variant="outline" @click="confirmPhoto = true">Save photo</x-ui.button>
                                        </form>
                                        <div x-show="confirmPhoto" x-cloak @keydown.escape.window="confirmPhoto = false" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4" role="dialog" aria-modal="true">
                                            <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl ring-1 ring-gray-200" @click.stop>
                                                <h3 class="text-sm font-bold text-gray-900">Confirm photo update</h3>
                                                <p class="mt-1.5 text-xs text-gray-600">Save this desk photo as the active ID photo for {{ $app->student_number }}? The previous photo version is preserved in history.</p>
                                                <div class="mt-4 flex justify-end gap-2">
                                                    <x-ui.button type="button" size="sm" variant="outline" @click="confirmPhoto = false">Cancel</x-ui.button>
                                                    <x-ui.button type="button" size="sm" @click="$refs.photoForm.submit()">Confirm &amp; Save</x-ui.button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @else
                                <form method="POST" action="{{ route('registrar.claiming.verify', $sched) }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                                    @csrf
                                    <input type="hidden" name="info_check_passed" value="1">
                                    <select name="photo_status" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                                        <option value="photo_valid">Submitted Photo Valid</option>
                                        <option value="photo_invalid">Photo Invalid (Upload Face-to-Face)</option>
                                    </select>
                                    <input type="file" name="face_photo" accept="image/jpeg,image/png" class="block w-full text-xs text-gray-600">
                                    <div class="rounded-lg border border-cvsu-green/20 bg-cvsu-green-50/70 p-2.5 text-xs text-gray-700">
                                        <p class="font-semibold text-cvsu-green-dark">On-screen student notice:</p>
                                        <p class="mt-0.5">Face-to-face photo (if needed) and e-signature are captured only with you present to verify identity and issue your ID.</p>
                                        <label class="mt-2 flex items-start gap-2 font-medium text-gray-800">
                                            <input type="checkbox" name="claiming_notice_shown" value="1" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-cvsu-green">
                                            Notice shown to student &amp; student agrees to desk verification
                                        </label>
                                        <label class="mt-1.5 flex items-start gap-2 text-[11px] text-amber-800">
                                            <input type="checkbox" name="student_refused" value="1" class="mt-0.5 h-4 w-4 rounded border-amber-300 text-amber-600">
                                            Student refused face-to-face photo/signature (escalate to Registrar)
                                        </label>
                                    </div>
                                    <x-ui.button type="submit" size="sm">Confirm 2nd verification</x-ui.button>
                                </form>
                            @endif
                        </div>

                        {{-- Step 2: Desk Signature --}}
                        <div class="rounded-xl border border-gray-200 p-4" x-data="{ sigData: '', sigOk: false, confirmSig: false }">
                            <p class="text-xs font-semibold uppercase tracking-wider text-cvsu-green">2. Desk Signature</p>
                            @if ($claim && $claim->signature_document_id)
                                <p class="mt-2 text-sm font-medium text-cvsu-green">Signature captured ({{ $claim->signature_attempts }} attempt(s))</p>
                            @elseif ($claim)
                                <form x-ref="sigForm" method="POST" action="{{ route('registrar.claiming.signature', $sched) }}" enctype="multipart/form-data" class="mt-3 space-y-3"
                                      x-on:signature-change="sigOk = Boolean($event.detail && $event.detail.ok); sigData = ($event.detail && $event.detail.src && $event.detail.src.startsWith('data:')) ? $event.detail.src : ''">
                                    @csrf
                                    <input type="hidden" name="signature_data" x-bind:value="sigData">
                                    <x-ui.signature-upload name="signature_file" :compact="true" />
                                    <x-ui.button type="button" size="sm" x-bind:disabled="!sigOk" @click="confirmSig = true">Save desk signature</x-ui.button>
                                </form>
                                <div x-show="confirmSig" x-cloak @keydown.escape.window="confirmSig = false" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4" role="dialog" aria-modal="true">
                                    <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl ring-1 ring-gray-200" @click.stop>
                                        <h3 class="text-sm font-bold text-gray-900">Confirm desk signature</h3>
                                        <p class="mt-1.5 text-xs text-gray-600">Save this desk signature for {{ $app->student_number }} and proceed to ID printing?</p>
                                        <div class="mt-4 flex justify-end gap-2">
                                            <x-ui.button type="button" size="sm" variant="outline" @click="confirmSig = false">Cancel</x-ui.button>
                                            <x-ui.button type="button" size="sm" @click="$refs.sigForm.submit()">Confirm &amp; Save</x-ui.button>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <p class="mt-2 text-xs text-gray-500">Complete step 1 first.</p>
                            @endif
                        </div>

                        {{-- Step 3: Print Card (CR80 PDF / HID FARGO HDP6600) --}}
                        <div class="rounded-xl border border-gray-200 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-cvsu-green">3. Print CR80 ID Card</p>
                            @if ($claim && $claim->signature_document_id)
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('registrar.printing.create', $app) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="driver" value="browser">
                                        @if ($latestJob)
                                            <input type="text" name="reprint_reason" required placeholder="Reprint reason" class="min-h-[34px] rounded-lg border border-gray-300 px-2.5 py-1 text-xs">
                                        @endif
                                        <x-ui.button type="submit" size="sm" variant="outline">{{ $latestJob ? 'Reprint CR80 PDF' : 'Generate CR80 Print PDF' }}</x-ui.button>
                                    </form>
                                    @if ($latestJob)
                                        <x-ui.button size="sm" href="{{ route('registrar.printing.pdf', $latestJob) }}" target="_blank">Open Print PDF</x-ui.button>
                                        @if ($latestJob->status->value !== 'printed')
                                            <form method="POST" action="{{ route('registrar.printing.printed', $latestJob) }}">
                                                @csrf
                                                <x-ui.button type="submit" size="sm" variant="gold">Mark Printed OK</x-ui.button>
                                            </form>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-cvsu-green-50 px-2.5 py-1 text-xs font-semibold text-cvsu-green">Printed</span>
                                        @endif
                                    @endif
                                </div>
                            @else
                                <p class="mt-2 text-xs text-gray-500">Complete step 2 first.</p>
                            @endif
                        </div>

                        {{-- Step 4: Mark as Claimed --}}
                        <div class="rounded-xl border border-gray-200 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-cvsu-green">4. Release &amp; Mark Claimed</p>
                            @if ($latestJob && $latestJob->status->value === 'printed')
                                <form method="POST" action="{{ route('registrar.claiming.mark-claimed', $app) }}" class="mt-3">
                                    @csrf
                                    <x-ui.button type="submit" size="sm">Mark as Claimed</x-ui.button>
                                </form>
                            @else
                                <p class="mt-2 text-xs text-gray-500">Available after print job reaches Printed status.</p>
                            @endif
                        </div>
                    </div>
                @endif
            @endif
        </x-ui.card>
    @else
        <x-ui.card>
            <x-ui.empty-state icon="qr" title="Find a student by their claiming reference" text="Scanning or typing a reference only looks up the record and never changes status automatically." />
        </x-ui.card>
    @endif
</x-layouts.portal>
