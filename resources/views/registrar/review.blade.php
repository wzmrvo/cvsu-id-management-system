<x-layouts.portal role="registrar" active="verification" title="Review application">
<div x-data="{
        c: { photo: false, signature: false, info: false },
        editOpen: false,
        s: {
            student_number: '202406340',
            full_name: 'LORAINE R. PELIÑA',
            program: 'BACHELOR OF SCIENCE IN INFORMATION TECHNOLOGY',
            sex: 'Female',
            blood_type: 'O',
            guardian_name: 'DANA PELIÑA',
            guardian_contact: '0908-253-4626',
            address: 'GREENVILLE HOMES SUBDIVISION, SAHUD-ULAN, TANZA, CAVITE',
            date_submitted: 'Dec 6, 2026 · 9:42 AM'
        },
        get all() { return this.c.photo && this.c.signature && this.c.info },
        selectAll() {
            const target = !this.all;
            this.c.photo = target;
            this.c.signature = target;
            this.c.info = target;
        },
        saveSpotEdit() {
            this.editOpen = false;
            this.$dispatch('toast', { message: 'Student details updated on the spot and reflected in the ID preview.', type: 'success' });
        }
    }">
    <x-ui.page-header title="Review application" subtitle="CVSU-ID-2026-00418 · Date submitted: Dec 6, 2026 · 9:42 AM"
        :crumbs="[['Registrar workspace', '/registrar'], ['First verification', '/registrar/verification'], ['Review', null]]">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button size="sm" variant="outline" x-on:click="editOpen = true">Edit student details (On-the-spot)</x-ui.button>
                <x-ui.badge status="review" />
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Main --}}
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="Student &amp; Guardian details vs CvSU student record">
                <x-slot:actions>
                    <button type="button" x-on:click="editOpen = true" class="text-xs font-semibold text-cvsu-green hover:underline">Edit on the spot</button>
                </x-slot:actions>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-2.5">Field</th>
                                <th class="px-4 py-2.5">Submitted / Current</th>
                                <th class="px-4 py-2.5">CvSU Record (CSV)</th>
                                <th class="px-4 py-2.5">Result</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            <tr><td class="px-4 py-2.5 text-gray-500">Student number</td><td class="px-4 py-2.5 font-mono font-medium" x-text="s.student_number"></td><td class="px-4 py-2.5 font-mono font-medium">202406340</td><td class="px-4 py-2.5"><x-ui.badge status="match" /></td></tr>
                            <tr><td class="px-4 py-2.5 text-gray-500">Name on ID</td><td class="px-4 py-2.5 font-medium" x-text="s.full_name"></td><td class="px-4 py-2.5 font-medium">LORAINE R. PELIÑA</td><td class="px-4 py-2.5"><x-ui.badge status="match" /></td></tr>
                            <tr><td class="px-4 py-2.5 text-gray-500">Program</td><td class="px-4 py-2.5 font-medium" x-text="s.program"></td><td class="px-4 py-2.5 font-medium">BACHELOR OF SCIENCE IN INFORMATION TECHNOLOGY</td><td class="px-4 py-2.5"><x-ui.badge status="match" /></td></tr>
                            <tr><td class="px-4 py-2.5 text-gray-500">Date submitted</td><td class="px-4 py-2.5 font-medium" x-text="s.date_submitted"></td><td class="px-4 py-2.5 text-gray-500">—</td><td class="px-4 py-2.5"><x-ui.badge status="match" label="Recorded" /></td></tr>
                            <tr><td class="px-4 py-2.5 text-gray-500">Sex · Blood type</td><td class="px-4 py-2.5 font-medium" x-text="s.sex + ' · ' + s.blood_type"></td><td class="px-4 py-2.5 text-gray-500">Student input</td><td class="px-4 py-2.5"><x-ui.badge status="match" /></td></tr>
                            <tr><td class="px-4 py-2.5 text-gray-500">Home address</td><td class="px-4 py-2.5 font-medium" x-text="s.address"></td><td class="px-4 py-2.5 text-gray-500">PSGC verified</td><td class="px-4 py-2.5"><x-ui.badge status="match" /></td></tr>
                            <tr><td class="px-4 py-2.5 text-gray-500">Guardian</td><td class="px-4 py-2.5 font-medium" x-text="s.guardian_name + ' (' + s.guardian_contact + ')'"></td><td class="px-4 py-2.5 text-gray-500">Emergency contact</td><td class="px-4 py-2.5"><x-ui.badge status="match" /></td></tr>
                        </tbody>
                    </table>
                </div>
            </x-ui.card>

            {{-- Physical ID Card Preview inside Registrar Review --}}
            <x-ui.card title="ID Card Layout Preview (Front &amp; Back)">
                <x-ui.id-card-preview
                    :reactive="true"
                    student-number="s.student_number"
                    full-name="s.full_name"
                    program="s.program"
                    photo-src="null"
                    signature-src="'{{ asset('images/sample-signature.svg') }}'"
                    guardian-name="s.guardian_name"
                    guardian-contact="s.guardian_contact"
                    address="s.address"
                    sex="s.sex"
                    blood-type="s.blood_type"
                />
            </x-ui.card>
        </div>

        {{-- Side --}}
        <div class="space-y-6">
            <x-ui.card title="Submitted photo">
                <button type="button" class="group relative mx-auto block" x-on:click="$dispatch('open-modal', 'photo-zoom')" aria-label="Zoom photo">
                    <x-ui.photo class="h-52 w-44" />
                    <span class="absolute bottom-2 right-2 flex items-center gap-1 rounded-md bg-white/90 px-2 py-1 text-xs font-medium shadow-sm group-hover:bg-white"><x-ui.icon name="zoom" class="h-3.5 w-3.5" /> Zoom</span>
                </button>
                <p class="mt-3 text-center text-xs text-gray-500">Photo: IMG_0421.jpg · 600 x 600 px</p>
            </x-ui.card>

            <x-ui.card title="Submitted e-signature">
                <button type="button" class="group relative mx-auto block w-full" x-on:click="$dispatch('open-modal', 'signature-zoom')" aria-label="Zoom submitted e-signature">
                    <div class="grid min-h-32 place-items-center overflow-hidden rounded-lg border border-gray-200 bg-white p-3">
                        <img src="{{ asset('images/sample-signature.svg') }}" alt="Submitted handwritten e-signature" class="max-h-28 w-full object-contain">
                    </div>
                    <span class="absolute bottom-2 right-2 flex items-center gap-1 rounded-md bg-white/90 px-2 py-1 text-xs font-medium shadow-sm group-hover:bg-white"><x-ui.icon name="zoom" class="h-3.5 w-3.5" /> Zoom</span>
                </button>
                <p class="mt-3 text-center text-xs text-gray-500">Signature: student_signature.png</p>
            </x-ui.card>

            <x-ui.card title="Verification checklist">
                <x-slot:actions>
                    <button type="button" x-on:click="selectAll()"
                        class="rounded-md bg-cvsu-green-50 px-2.5 py-1 text-xs font-semibold text-cvsu-green hover:bg-cvsu-green hover:text-white transition"
                        x-text="all ? 'Unselect all' : 'Select all'"></button>
                </x-slot:actions>
                <div class="space-y-3 text-sm">
                    @foreach([
                        'photo' => 'Photo: CvSU uniform, plain white background, clear and front-facing',
                        'signature' => 'E-signature is clear and readable',
                        'info' => 'ID details (Program, Guardian, Address, Sex, Blood Type) are accurate'
                    ] as $k => $l)
                        <label class="flex items-start gap-2.5"><input type="checkbox" x-model="c.{{ $k }}" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green"><span>{{ $l }}</span></label>
                    @endforeach
                </div>
                <p x-show="!all" class="mt-3 text-xs text-gray-500">Approval unlocks after all checks are ticked (or click Select all).</p>
            </x-ui.card>

            <x-ui.card title="Decision">
                <x-ui.textarea label="Remarks" name="remarks" rows="3">Information matches the CvSU student record. Photo and signature meet requirements.</x-ui.textarea>
                <div class="mt-4 grid gap-2">
                    <x-ui.button x-bind:disabled="!all" x-on:click="$dispatch('open-modal', 'approve')"><x-ui.icon name="check" /> Approve application</x-ui.button>
                    <x-ui.button variant="outline" href="{{ url('/registrar/verification/correction') }}">Request correction</x-ui.button>
                    <x-ui.button variant="danger-outline" href="{{ url('/registrar/verification/reject') }}">Reject</x-ui.button>
                </div>
            </x-ui.card>
        </div>
    </div>

    {{-- On-the-spot Edit Modal for Registrar/ID Personnel --}}
    <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
        <div class="w-full max-w-xl rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h2 class="text-lg font-semibold text-cvsu-ink">Edit student details (On-the-spot)</h2>
                <button type="button" x-on:click="editOpen = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600">&times;</button>
            </div>
            <form class="mt-4 grid gap-3 sm:grid-cols-2" x-on:submit.prevent="saveSpotEdit()">
                <x-ui.field label="Name on ID" name="edit_name" x-model="s.full_name" />
                <x-ui.field label="Student number" name="edit_sn" x-model="s.student_number" />
                <div class="sm:col-span-2"><x-ui.field label="Program" name="edit_program" x-model="s.program" /></div>
                <x-ui.field label="Sex" name="edit_sex" x-model="s.sex" />
                <x-ui.field label="Blood type" name="edit_blood" x-model="s.blood_type" />
                <x-ui.field label="Guardian name" name="edit_gname" x-model="s.guardian_name" />
                <x-ui.field label="Guardian contact" name="edit_gcontact" x-model="s.guardian_contact" />
                <div class="sm:col-span-2"><x-ui.field label="Home address" name="edit_addr" x-model="s.address" /></div>
                <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                    <x-ui.button type="button" variant="outline" x-on:click="editOpen = false">Cancel</x-ui.button>
                    <x-ui.button type="submit">Save on-the-spot changes</x-ui.button>
                </div>
            </form>
        </div>
    </div>

    <x-ui.confirm name="approve" title="Approve this application?" message="The student will be notified. Their already-selected claiming date and session remain unchanged. This action is recorded with your name." confirm-label="Approve" :href="url('/registrar/verification/approved')" />
    <x-ui.modal name="photo-zoom" title="Submitted photo" max-width="max-w-lg"><x-ui.photo class="mx-auto h-96 w-80 max-w-full" /></x-ui.modal>
    <x-ui.modal name="signature-zoom" title="Submitted e-signature" max-width="max-w-2xl">
        <div class="grid min-h-48 place-items-center rounded-lg border border-gray-200 bg-white p-6">
            <img src="{{ asset('images/sample-signature.svg') }}" alt="Large preview of submitted handwritten e-signature" class="max-h-64 w-full object-contain">
        </div>
        <p class="mt-3 text-xs text-gray-500">student_signature.png · JPG/PNG signature preview</p>
    </x-ui.modal>
</div>
</x-layouts.portal>
