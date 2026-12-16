<x-layouts.portal role="admin" active="data" title="Academic Year Rollover">
    <x-ui.page-header title="Academic year rollover" subtitle="Close an academic year, archive records, move closed data to Trash, and open the next term." :crumbs="[['System administration', route('admin.dashboard')], ['Data Management', route('admin.data.overview')], ['Academic year rollover', null]]" />

    @include('admin.data._nav', ['tab' => 'rollover'])

    <div
        x-data="{
            closingYear: '{{ $currentTerm['year'] }}',
            newYear: '{{ ((int) substr($currentTerm['year'], 0, 4) + 1) . '-' . ((int) substr($currentTerm['year'], 5, 4) + 1) }}',
            newSemester: '1st',
            previewData: null,
            archiveData: null,
            carryOver: true,
            dryRun: false,
            categories: ['claimed_applications', 'graduated_accounts'],
            phrase: '',
            password: '',
            loading: false,
            error: '',
            result: null,
            async runPreview() {
                this.error = '';
                this.loading = true;
                try {
                    const res = await fetch('{{ route('admin.data.rollover.preview') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body: JSON.stringify({ closing_year: this.closingYear })
                    });
                    const data = await res.json();
                    if (!res.ok) { this.error = data.message || 'Preview failed.'; return; }
                    this.previewData = data;
                } catch (e) { this.error = 'Unable to load preview.'; } finally { this.loading = false; }
            },
            async runArchive() {
                this.error = '';
                this.loading = true;
                try {
                    const res = await fetch('{{ route('admin.data.rollover.archive') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body: JSON.stringify({ closing_year: this.closingYear })
                    });
                    const data = await res.json();
                    if (!res.ok) { this.error = data.message || 'Archive failed.'; return; }
                    this.archiveData = data;
                } catch (e) { this.error = 'Unable to export archive.'; } finally { this.loading = false; }
            },
            async runExecute() {
                this.error = '';
                this.loading = true;
                try {
                    const res = await fetch('{{ route('admin.data.rollover.execute') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body: JSON.stringify({
                            closing_year: this.closingYear,
                            new_year: this.newYear,
                            new_semester: this.newSemester,
                            categories: this.categories,
                            carry_over_unclaimed: this.carryOver,
                            dry_run: this.dryRun,
                            archive_run_id: this.archiveData ? this.archiveData.run_id : null,
                            confirmation_phrase: this.phrase,
                            password: this.password
                        })
                    });
                    const data = await res.json();
                    if (!res.ok) { this.error = data.message || 'Rollover failed.'; return; }
                    this.result = data;
                } catch (e) { this.error = 'Rollover request failed.'; } finally { this.loading = false; }
            }
        }"
        class="space-y-6"
    >
        <x-ui.card title="1. Choose Academic Year to Close &amp; Preview">
            <p class="text-xs text-gray-600">Current open term: <strong>{{ $currentTerm['year'] }} · {{ $currentTerm['semester'] }}</strong></p>
            <div class="mt-3 flex flex-wrap items-end gap-3">
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-700">Academic year to close</label>
                    <input type="text" x-model="closingYear" placeholder="2025-2026" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                </div>
                <x-ui.button type="button" @click="runPreview()" ::disabled="loading">Preview counts &amp; blockers</x-ui.button>
            </div>
            <p x-show="error" x-cloak class="mt-3 text-xs font-semibold text-red-700" x-text="error"></p>
        </x-ui.card>

        <template x-if="previewData">
            <div class="space-y-6">
                <x-ui.card title="2 &amp; 3. Counts, Blockers &amp; Keepers (Read-Only, No PII)">
                    <div class="grid gap-3 sm:grid-cols-4 text-xs">
                        <div class="rounded-lg bg-gray-50 p-3"><span class="text-gray-500">Claimed apps</span><p class="text-lg font-bold" x-text="previewData.claimed_applications"></p></div>
                        <div class="rounded-lg bg-gray-50 p-3"><span class="text-gray-500">Unclaimed apps</span><p class="text-lg font-bold" x-text="previewData.unclaimed_applications"></p></div>
                        <div class="rounded-lg bg-gray-50 p-3"><span class="text-gray-500">Documents</span><p class="text-lg font-bold" x-text="previewData.documents_count + ' (' + previewData.documents_mb + ' MB)'"></p></div>
                        <div class="rounded-lg bg-gray-50 p-3"><span class="text-gray-500">Graduated accounts</span><p class="text-lg font-bold" x-text="previewData.graduated_accounts"></p></div>
                    </div>
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900">
                        <p class="font-semibold">Blockers &amp; Keepers (never deleted by rollover):</p>
                        <ul class="mt-1 list-disc pl-5">
                            <li>Scheduled/Approved applications awaiting claim: <strong x-text="previewData.blockers.scheduled_or_approved"></strong></li>
                            <li>Open print jobs: <strong x-text="previewData.blockers.open_print_jobs"></strong></li>
                            <li>Unconfirmed irregular accounts: <strong x-text="previewData.blockers.pending_irregular"></strong></li>
                            <li>Audit-chain checkpoint rows preserved: <strong x-text="previewData.keepers.audit_chain_checkpoint"></strong></li>
                        </ul>
                    </div>
                    <label class="mt-3 flex items-center gap-2 text-xs font-medium text-gray-700">
                        <input type="checkbox" x-model="carryOver" class="rounded border-gray-300 text-cvsu-green">
                        Carry over unclaimed open applications to the new academic year
                    </label>
                </x-ui.card>

                <x-ui.card title="4. Mandatory Archive Export">
                    <p class="text-xs text-gray-600">Export a SHA-256 verified archive before moving closed AY data to Trash.</p>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <x-ui.button type="button" variant="outline" @click="runArchive()" ::disabled="loading">Generate mandatory archive</x-ui.button>
                        <template x-if="archiveData">
                            <span class="text-xs font-medium text-cvsu-green-dark">
                                Archive ready (<span x-text="archiveData.rows"></span> rows · <span x-text="(archiveData.size_bytes / 1024).toFixed(1)"></span> KB · SHA-256: <code x-text="archiveData.sha256.slice(0, 12)"></code>…)
                            </span>
                        </template>
                    </div>
                </x-ui.card>

                <x-ui.card title="5, 6 &amp; 7. Select Categories, Confirm &amp; Open New AY">
                    <div class="grid gap-2 sm:grid-cols-2 text-xs">
                        <label class="flex items-center gap-2"><input type="checkbox" value="claimed_applications" x-model="categories" class="rounded border-gray-300 text-cvsu-green"> Claimed applications + documents (Trash)</label>
                        <label class="flex items-center gap-2"><input type="checkbox" value="graduated_accounts" x-model="categories" class="rounded border-gray-300 text-cvsu-green"> Graduated student accounts (Trash)</label>
                        <label class="flex items-center gap-2"><input type="checkbox" value="old_messages" x-model="categories" class="rounded border-gray-300 text-cvsu-green"> Old messages (Trash)</label>
                        <label class="flex items-center gap-2"><input type="checkbox" value="old_notifications" x-model="categories" class="rounded border-gray-300 text-cvsu-green"> Old notifications (Trash)</label>
                        <label class="flex items-center gap-2"><input type="checkbox" value="old_activity_logs" x-model="categories" class="rounded border-gray-300 text-cvsu-green"> Activity logs &gt; 90 days (Archive + Checkpoint)</label>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700">New Academic Year</label>
                            <input type="text" x-model="newYear" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700">New Semester</label>
                            <select x-model="newSemester" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                <option value="1st">1st</option>
                                <option value="2nd">2nd</option>
                                <option value="Midyear">Midyear</option>
                            </select>
                        </div>
                    </div>

                    <label class="mt-3 flex items-center gap-2 text-xs font-semibold text-gray-700">
                        <input type="checkbox" x-model="dryRun" class="rounded border-gray-300 text-cvsu-green">
                        Dry run only (simulate counts without changing data)
                    </label>

                    <div x-show="!dryRun" class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700">Type <code class="font-mono" x-text="'CLOSE ' + closingYear"></code></label>
                            <input type="text" x-model="phrase" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700">Confirm your password</label>
                            <input type="password" x-model="password" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="mt-4 flex justify-end">
                        <x-ui.button type="button" @click="runExecute()" ::disabled="loading">Execute AY rollover</x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        </template>

        <template x-if="result">
            <x-ui.alert variant="success">
                Rollover <span x-text="result.dry_run ? 'dry run' : 'completed'"></span>! Batch: <code x-text="result.batch_id"></code> · Counts: <code x-text="JSON.stringify(result.counts)"></code>
            </x-ui.alert>
        </template>
    </div>
</x-layouts.portal>
