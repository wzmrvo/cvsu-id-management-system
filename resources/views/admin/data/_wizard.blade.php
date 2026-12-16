@props(['cooldownSeconds' => 6])

<div
    x-data="dataManagementWizard({
        previewUrl: '{{ route('admin.data.preview') }}',
        exportUrl: '{{ route('admin.data.export') }}',
        confirmUrl: '{{ route('admin.data.confirm') }}',
        executeUrl: '{{ route('admin.data.execute') }}',
        csrf: '{{ csrf_token() }}',
        cooldownSeconds: {{ (int) $cooldownSeconds }}
    })"
    @open-data-wizard.window="open($event.detail)"
    @keydown.escape.window="if (isOpen) close()"
    x-show="isOpen"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-labelledby="dm-wizard-title"
>
    <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl ring-1 ring-gray-200 max-h-[90dvh] overflow-y-auto" @click.stop>
        <div class="flex items-start justify-between gap-4 border-b border-gray-100 pb-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-cvsu-green">Step <span x-text="step"></span> of 6</p>
                <h2 id="dm-wizard-title" class="text-lg font-bold text-gray-900" x-text="title"></h2>
            </div>
            <button type="button" @click="close()" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100" aria-label="Close wizard">✕</button>
        </div>

        <template x-if="error">
            <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" x-text="error"></div>
        </template>

        <template x-if="step === 1">
            <div class="mt-4 space-y-4">
                <p class="text-sm text-gray-600">Choose the date scope for <strong x-text="form.category"></strong> (<span x-text="form.action"></span>).</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Preset</label>
                        <select x-model="form.preset" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            <option value="all_eligible">All eligible items (include recent)</option>
                            <option value="deactivated" x-show="form.category === 'accounts'">Deactivated accounts (any age)</option>
                            <option value="older_than_30d">Older than 30 days</option>
                            <option value="older_than_90d">Older than 90 days</option>
                            <option value="older_than_180d">Older than 180 days</option>
                            <option value="older_than_1y">Older than 1 year</option>
                            <option value="older_than_3y">Older than 3 years</option>
                            <option value="date_range">Custom date range (Asia/Manila)</option>
                            <option value="batch_id" x-show="form.batch_id">Specific trash batch</option>
                        </select>
                    </div>
                    <div x-show="form.category === 'applications' || form.category === 'student_records'">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Academic year (optional)</label>
                        <input type="text" x-model="form.academic_year" placeholder="e.g. 2025-2026" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2" x-show="form.preset === 'date_range'">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">From date</label>
                        <input type="date" x-model="form.date_from" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">To date</label>
                        <input type="date" x-model="form.date_to" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                    <button type="button" @click="close()" class="rounded-lg px-4 py-2 text-sm font-semibold text-gray-700 ring-1 ring-gray-300">Cancel</button>
                    <button type="button" @click="runPreview()" :disabled="loading" class="rounded-lg bg-cvsu-green px-4 py-2 text-sm font-semibold text-white hover:bg-cvsu-green-dark disabled:opacity-50">
                        <span x-show="!loading">Preview impact →</span>
                        <span x-show="loading">Calculating…</span>
                    </button>
                </div>
            </div>
        </template>

        <template x-if="step === 2 && preview">
            <div class="mt-4 space-y-4">
                <div class="rounded-xl bg-gray-50 p-4 ring-1 ring-gray-200">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-semibold text-gray-900">Matched items</span>
                        <span class="text-xl font-bold text-cvsu-green" x-text="preview.total"></span>
                    </div>
                    <div class="mt-2 space-y-1 text-xs text-gray-600">
                        <template x-for="(count, table) in preview.counts" :key="table">
                            <div class="flex justify-between"><span x-text="table"></span><span class="font-semibold" x-text="count"></span></div>
                        </template>
                    </div>
                </div>
                <template x-if="preview.excluded_reasons && preview.excluded_reasons.length">
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                        <p class="font-semibold mb-1">Automatic safety exclusions:</p>
                        <ul class="list-disc pl-4 space-y-0.5">
                            <template x-for="r in preview.excluded_reasons" :key="r"><li x-text="r"></li></template>
                        </ul>
                    </div>
                </template>
                <div class="flex justify-between gap-3 pt-4 border-t border-gray-100">
                    <button type="button" @click="step = 1" class="rounded-lg px-4 py-2 text-sm font-semibold text-gray-700 ring-1 ring-gray-300">← Back</button>
                    <button type="button" @click="step = 3" :disabled="preview.total === 0" class="rounded-lg bg-cvsu-green px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Continue →</button>
                </div>
            </div>
        </template>

        <template x-if="step === 3">
            <div class="mt-4 space-y-4">
                <p class="text-sm text-gray-700">Optionally generate a redacted gzipped NDJSON archive before proceeding (recommended for purge/anonymize).</p>
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" @click="runExport()" :disabled="loading" class="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-gray-800 ring-1 ring-gray-300 hover:bg-gray-50">
                        Generate archive (.ndjson.gz)
                    </button>
                    <span class="text-xs text-emerald-700 font-semibold" x-show="archive.path">Archive ready (<span x-text="archive.rows"></span> rows)</span>
                </div>
                <label class="flex items-start gap-2 text-sm text-gray-700">
                    <input type="checkbox" x-model="form.export_acknowledged" class="mt-1 rounded border-gray-300" />
                    <span>I confirm I have reviewed the scope and backed up or archived any records required by university retention rules.</span>
                </label>
                <div class="flex justify-between gap-3 pt-4 border-t border-gray-100">
                    <button type="button" @click="step = 2" class="rounded-lg px-4 py-2 text-sm font-semibold text-gray-700 ring-1 ring-gray-300">← Back</button>
                    <button type="button" @click="step = 4" :disabled="form.action === 'purge' && !form.export_acknowledged" class="rounded-lg bg-cvsu-green px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Continue →</button>
                </div>
            </div>
        </template>

        <template x-if="step === 4 && preview">
            <div class="mt-4 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Reason for audit log *</label>
                    <input type="text" x-model="form.reason" placeholder="e.g., End-of-term cleanup SY 2025-2026" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Type <code class="rounded bg-gray-100 px-1.5 py-0.5 font-bold" x-text="expectedPhrase()"></code> to confirm *
                    </label>
                    <input type="text" x-model="form.typed_phrase" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm font-mono" />
                </div>
                <div class="flex justify-between gap-3 pt-4 border-t border-gray-100">
                    <button type="button" @click="step = 3" class="rounded-lg px-4 py-2 text-sm font-semibold text-gray-700 ring-1 ring-gray-300">← Back</button>
                    <button type="button" @click="startCooldown()" :disabled="!form.reason || form.typed_phrase.trim().toUpperCase() !== expectedPhrase()" class="rounded-lg bg-cvsu-green px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Continue →</button>
                </div>
            </div>
        </template>

        <template x-if="step === 5">
            <div class="mt-4 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Re-enter your Admin password *</label>
                    <input type="password" x-model="form.password" autocomplete="current-password" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
                </div>
                <div class="rounded-xl border px-3.5 py-2.5 text-xs"
                     :class="form.action === 'purge' ? 'border-red-200 bg-red-50 text-red-900' : 'border-amber-200 bg-amber-50 text-amber-900'">
                    <template x-if="form.action === 'purge'">
                        <span><strong>Warning:</strong> This action is irreversible and cannot be undone.</span>
                    </template>
                    <template x-if="form.action !== 'purge'">
                        <span>This operation will be logged in the Data Management audit history.</span>
                    </template>
                </div>
                <p class="text-xs text-gray-600" x-show="cooldown > 0">
                    Safety countdown: <strong x-text="cooldown"></strong>s remaining…
                </p>
                <div class="flex justify-between gap-3 pt-4 border-t border-gray-100">
                    <button type="button" @click="step = 4" class="rounded-lg px-4 py-2 text-sm font-semibold text-gray-700 ring-1 ring-gray-300">← Back</button>
                    <button type="button" @click="confirmAndExecute()" :disabled="loading || cooldown > 0 || !form.password" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50">
                        <span x-show="!loading">Confirm & Execute</span>
                        <span x-show="loading">Executing…</span>
                    </button>
                </div>
            </div>
        </template>

        <template x-if="step === 6 && result">
            <div class="mt-4 space-y-4">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                    <p class="font-semibold">Operation completed</p>
                    <p class="mt-1 text-xs">Batch ID: <code x-text="result.batch_id"></code></p>
                </div>
                <div class="flex justify-end pt-2">
                    <button type="button" @click="window.location.reload()" class="rounded-lg bg-cvsu-green px-4 py-2 text-sm font-semibold text-white">Done & Refresh</button>
                </div>
            </div>
        </template>
    </div>
</div>

<script>
function dataManagementWizard(cfg) {
    return {
        isOpen: false,
        step: 1,
        loading: false,
        error: '',
        title: 'Data Management Operation',
        preview: null,
        archive: { path: null, sha256: null, rows: 0 },
        result: null,
        cooldown: 0,
        timer: null,
        form: {
            category: 'notifications',
            action: 'trash',
            preset: 'older_than_90d',
            date_from: '',
            date_to: '',
            academic_year: '',
            batch_id: '',
            export_acknowledged: false,
            reason: '',
            typed_phrase: '',
            password: ''
        },
        open(detail) {
            this.isOpen = true;
            this.step = 1;
            this.error = '';
            this.preview = null;
            this.result = null;
            this.archive = { path: null, sha256: null, rows: 0 };
            this.form.category = detail.category || 'notifications';
            this.form.action = detail.action || 'trash';
            this.form.batch_id = detail.batchId || '';
            this.form.preset = detail.batchId ? 'batch_id' : 'older_than_90d';
            this.form.typed_phrase = '';
            this.form.password = '';
            this.form.reason = '';
            this.form.export_acknowledged = false;
            this.title = `${this.form.action.toUpperCase()} · ${this.form.category}`;
        },
        close() {
            this.isOpen = false;
            if (this.timer) clearInterval(this.timer);
        },
        expectedPhrase() {
            const verbMap = { restore: 'RESTORE', purge: 'PURGE', anonymize: 'ANONYMIZE', trash: 'TRASH' };
            const verb = verbMap[this.form.action] || 'TRASH';
            return `${verb} ${this.preview ? this.preview.total : 0}`;
        },
        startCooldown() {
            this.step = 5;
            this.cooldown = cfg.cooldownSeconds;
            if (this.timer) clearInterval(this.timer);
            this.timer = setInterval(() => {
                if (this.cooldown > 0) this.cooldown--;
                else clearInterval(this.timer);
            }, 1000);
        },
        async runPreview() {
            this.loading = true;
            this.error = '';
            try {
                const res = await fetch(cfg.previewUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                    body: JSON.stringify(this.form)
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Preview failed');
                this.preview = data;
                this.step = 2;
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loading = false;
            }
        },
        async runExport() {
            this.loading = true;
            this.error = '';
            try {
                const res = await fetch(cfg.exportUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                    body: JSON.stringify(this.form)
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Export failed');
                this.archive = data;
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loading = false;
            }
        },
        async confirmAndExecute() {
            this.loading = true;
            this.error = '';
            try {
                const confirmRes = await fetch(cfg.confirmUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                    body: JSON.stringify({
                        ...this.form,
                        snapshot_hash: this.preview.snapshot_hash,
                        archive_path: this.archive.path,
                        archive_sha256: this.archive.sha256
                    })
                });
                const confirmData = await confirmRes.json();
                if (!confirmRes.ok) throw new Error(confirmData.message || 'Confirmation failed');

                const execRes = await fetch(cfg.executeUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                    body: JSON.stringify({ token: confirmData.token, reason: this.form.reason })
                });
                const execData = await execRes.json();
                if (!execRes.ok) throw new Error(execData.message || 'Execution failed');
                this.result = execData;
                this.step = 6;
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
