<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLogCheckpoint;
use App\Models\DataManagementRun;
use App\Models\Setting;
use App\Services\AcademicTermService;
use App\Services\DataManagement\AcademicYearRolloverService;
use App\Services\DataManagement\ArchiveExportService;
use App\Services\DataManagement\ConfirmationService;
use App\Services\DataManagement\DataFilter;
use App\Services\DataManagement\FileStorageMeter;
use App\Services\DataManagement\SnapshotService;
use App\Services\DataManagement\StorageMeter;
use App\Services\DataManagement\TrashCategoryRegistry;
use App\Services\DataManagement\TrashService;
use App\Services\DataManagement\UpkeepService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataManagementController extends Controller
{
    public function __construct(
        private readonly StorageMeter $meter,
        private readonly TrashCategoryRegistry $registry,
        private readonly SnapshotService $snapshots,
        private readonly ConfirmationService $confirmation,
        private readonly TrashService $trashService,
        private readonly ArchiveExportService $archives,
        private readonly UpkeepService $upkeep,
    ) {}

    public function overview(): View
    {
        $storage = $this->meter->measure();
        $categories = $this->registry->all();
        $recentRuns = DataManagementRun::query()->with('actor:id,name,email')->latest('created_at')->limit(5)->get();

        return view('admin.data.overview', [
            'storage' => $storage,
            'fileStorage' => app(FileStorageMeter::class)->summary(true),
            'categories' => $categories,
            'recentRuns' => $recentRuns,
            'cooldownSeconds' => (int) (Setting::getValue('data.cooldown_seconds')['value'] ?? 10),
            'allowHardDelete' => (bool) config('data_management.allow_hard_delete'),
            'allowFloorOverride' => (bool) config('data_management.allow_floor_override'),
            'productionBlocked' => app()->isProduction() && ! config('data_management.allow_destructive_in_production'),
        ]);
    }

    public function trash(): View
    {
        $categories = $this->registry->all();
        $trashedSummary = [];

        foreach ($categories as $key => $category) {
            if ($key === 'upkeep') {
                continue;
            }
            $tables = method_exists($category, 'allTables') ? $category->allTables() : [$category->primaryTable()];
            $rows = collect();

            foreach ($tables as $table) {
                $tableRows = DB::table($table)
                    ->whereNotNull('deleted_at')
                    ->selectRaw('trash_batch_id, COUNT(*) as total, MIN(deleted_at) as trashed_at, MAX(deleted_reason) as reason')
                    ->groupBy('trash_batch_id')
                    ->orderByDesc('trashed_at')
                    ->limit(25)
                    ->get()
                    ->map(function (object $batch) use ($table): object {
                        $batch->table = $table;
                        $batch->items = $this->describeBatchItems($table, $batch->trash_batch_id);

                        return $batch;
                    });
                $rows = $rows->merge($tableRows);
            }

            if ($rows->isNotEmpty()) {
                $trashedSummary[$key] = [
                    'category' => $category,
                    'batches' => $rows,
                ];
            }
        }

        return view('admin.data.trash', [
            'trashedSummary' => $trashedSummary,
            'allowHardDelete' => (bool) config('data_management.allow_hard_delete')
                && (! app()->isProduction() || (bool) config('data_management.allow_destructive_in_production')),
            'cooldownSeconds' => (int) (Setting::getValue('data.cooldown_seconds')['value'] ?? 6),
        ]);
    }

    public function restoreBatch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:48'],
            'batch_id' => ['required', 'string', 'max:36'],
        ]);

        try {
            $run = $this->trashService->execute(
                actor: $request->user(),
                action: 'restore',
                categoryKey: $data['category'],
                filter: DataFilter::fromArray(['preset' => 'batch_id', 'batch_id' => $data['batch_id']]),
                reason: 'Restored from Trash by administrator',
            );

            return redirect()->route('admin.data.trash')
                ->with('status', 'Restored batch '.$run->batch_id.' from Trash.');
        } catch (DomainException $e) {
            return redirect()->route('admin.data.trash')->withErrors(['trash' => $e->getMessage()]);
        } catch (\Throwable $e) {
            Log::error('Trash permanent purge failed', [
                'category' => $data['category'],
                'batch_id' => $data['batch_id'],
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.data.trash')->withErrors(['trash' => 'Could not permanently delete this batch: '.$e->getMessage()]);
        }
    }

    public function purgeBatch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:48'],
            'batch_id' => ['required', 'string', 'max:36'],
        ]);

        try {
            $run = $this->trashService->execute(
                actor: $request->user(),
                action: 'purge',
                categoryKey: $data['category'],
                filter: DataFilter::fromArray(['preset' => 'batch_id', 'batch_id' => $data['batch_id']]),
                reason: 'Permanently deleted from Trash by administrator',
            );

            return redirect()->route('admin.data.trash')
                ->with('status', 'Permanently deleted batch '.$run->batch_id.'.');
        } catch (DomainException $e) {
            return redirect()->route('admin.data.trash')->withErrors(['trash' => $e->getMessage()]);
        } catch (\Throwable $e) {
            Log::error('Trash permanent purge failed', [
                'category' => $data['category'],
                'batch_id' => $data['batch_id'],
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.data.trash')->withErrors(['trash' => 'Could not permanently delete this batch: '.$e->getMessage()]);
        }
    }

    public function restoreBulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'entries' => ['required', 'array', 'min:1'],
            'entries.*' => ['required', 'string', 'max:96'],
        ]);

        $parsed = $this->parseBulkEntries($data['entries']);
        if (empty($parsed)) {
            return redirect()->route('admin.data.trash')->withErrors(['trash' => 'No valid trashed batches were selected.']);
        }

        $succeeded = 0;
        $errors = [];

        foreach ($parsed as [$category, $batchId]) {
            try {
                $this->trashService->execute(
                    actor: $request->user(),
                    action: 'restore',
                    categoryKey: $category,
                    filter: DataFilter::fromArray(['preset' => 'batch_id', 'batch_id' => $batchId]),
                    reason: 'Bulk restored from Trash by administrator',
                );
                $succeeded++;
            } catch (DomainException $e) {
                $errors[] = "{$category} ({$batchId}): ".$e->getMessage();
            } catch (\Throwable $e) {
                Log::error('Bulk trash restore failed', [
                    'category' => $category,
                    'batch_id' => $batchId,
                    'error' => $e->getMessage(),
                ]);
                $errors[] = "{$category} ({$batchId}): ".$e->getMessage();
            }
        }

        $redirect = redirect()->route('admin.data.trash');
        if ($succeeded > 0) {
            $redirect->with('status', "Restored {$succeeded} batch(es) from Trash.");
        }
        if (! empty($errors)) {
            $redirect->withErrors(['trash' => implode(' | ', $errors)]);
        }

        return $redirect;
    }

    public function purgeBulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'entries' => ['required', 'array', 'min:1'],
            'entries.*' => ['required', 'string', 'max:96'],
        ]);

        $parsed = $this->parseBulkEntries($data['entries']);
        if (empty($parsed)) {
            return redirect()->route('admin.data.trash')->withErrors(['trash' => 'No valid trashed batches were selected.']);
        }

        $order = [
            'photos_files' => 1,
            'applications' => 2,
            'messages' => 3,
            'notifications' => 4,
            'requests' => 5,
            'student_records' => 6,
            'activity_log' => 7,
            'accounts' => 8,
        ];
        usort($parsed, fn (array $a, array $b): int => ($order[$a[0]] ?? 9) <=> ($order[$b[0]] ?? 9));

        $succeeded = 0;
        $errors = [];

        foreach ($parsed as [$category, $batchId]) {
            try {
                $this->trashService->execute(
                    actor: $request->user(),
                    action: 'purge',
                    categoryKey: $category,
                    filter: DataFilter::fromArray(['preset' => 'batch_id', 'batch_id' => $batchId]),
                    reason: 'Bulk permanently deleted from Trash by administrator',
                );
                $succeeded++;
            } catch (DomainException $e) {
                $errors[] = "{$category} ({$batchId}): ".$e->getMessage();
            } catch (\Throwable $e) {
                Log::error('Bulk trash permanent purge failed', [
                    'category' => $category,
                    'batch_id' => $batchId,
                    'error' => $e->getMessage(),
                ]);
                $errors[] = "{$category} ({$batchId}): ".$e->getMessage();
            }
        }

        $redirect = redirect()->route('admin.data.trash');
        if ($succeeded > 0) {
            $redirect->with('status', "Permanently deleted {$succeeded} batch(es) from Trash.");
        }
        if (! empty($errors)) {
            $redirect->withErrors(['trash' => implode(' | ', $errors)]);
        }

        return $redirect;
    }

    /**
     * Parse unique "category|batch_id" entries submitted by the bulk trash UI.
     *
     * @param  array<int, string>  $rawEntries
     * @return list<array{0: string, 1: string}>
     */
    private function parseBulkEntries(array $rawEntries): array
    {
        $parsed = [];
        foreach (array_values(array_unique($rawEntries)) as $entry) {
            if (! str_contains($entry, '|')) {
                continue;
            }
            [$category, $batchId] = explode('|', $entry, 2);
            $category = trim($category);
            $batchId = trim($batchId);
            if ($category !== '' && $batchId !== '') {
                $parsed[] = [$category, $batchId];
            }
        }

        return $parsed;
    }

    public function activity(): View
    {
        $totalLogs = DB::table('activity_logs')->count();
        $trashedLogs = DB::table('activity_logs')->whereNotNull('deleted_at')->count();
        $checkpoints = ActivityLogCheckpoint::query()->with('actor:id,name')->latest('created_at')->limit(20)->get();

        return view('admin.data.activity', [
            'totalLogs' => $totalLogs,
            'trashedLogs' => $trashedLogs,
            'checkpoints' => $checkpoints,
            'allowHardDelete' => (bool) config('data_management.allow_hard_delete'),
            'allowLogClearAll' => (bool) config('data_management.allow_log_clear_all'),
            'cooldownSeconds' => (int) (Setting::getValue('data.cooldown_seconds')['value'] ?? 10),
        ]);
    }

    public function history(): View
    {
        $runs = DataManagementRun::query()
            ->with('actor:id,name,email')
            ->latest('created_at')
            ->paginate(25);

        return view('admin.data.history', [
            'runs' => $runs,
        ]);
    }

    public function settings(): View
    {
        return view('admin.data.settings', [
            'holdDays' => (int) (Setting::getValue('trash.hold_days')['value'] ?? 30),
            'holdDaysLog' => (int) (Setting::getValue('trash.hold_days_activity_log')['value'] ?? 7),
            'autoPurgeEnabled' => (bool) (Setting::getValue('trash.auto_purge_enabled')['enabled'] ?? false),
            'floors' => Setting::getValue('retention_floor_days', []),
            'dbLimitMb' => (int) (Setting::getValue('data.db_limit_mb')['value'] ?? 512),
            'maxBatchItems' => (int) (Setting::getValue('data.max_batch_items')['value'] ?? 20000),
            'cooldownSeconds' => (int) (Setting::getValue('data.cooldown_seconds')['value'] ?? 10),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hold_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'hold_days_activity_log' => ['required', 'integer', 'min:1', 'max:3650'],
            'auto_purge_enabled' => ['nullable', 'boolean'],
            'db_limit_mb' => ['required', 'integer', 'min:32', 'max:102400'],
            'max_batch_items' => ['required', 'integer', 'min:100', 'max:100000'],
            'cooldown_seconds' => ['required', 'integer', 'min:3', 'max:60'],
        ]);

        $actorId = $request->user()?->id;

        Setting::query()->updateOrCreate(['key' => 'trash.hold_days'], ['value' => ['value' => (int) $validated['hold_days']], 'updated_by' => $actorId]);
        Setting::query()->updateOrCreate(['key' => 'trash.hold_days_activity_log'], ['value' => ['value' => (int) $validated['hold_days_activity_log']], 'updated_by' => $actorId]);
        Setting::query()->updateOrCreate(['key' => 'trash.auto_purge_enabled'], ['value' => ['enabled' => (bool) ($validated['auto_purge_enabled'] ?? false)], 'updated_by' => $actorId]);
        Setting::query()->updateOrCreate(['key' => 'data.db_limit_mb'], ['value' => ['value' => (int) $validated['db_limit_mb']], 'updated_by' => $actorId]);
        Setting::query()->updateOrCreate(['key' => 'data.max_batch_items'], ['value' => ['value' => (int) $validated['max_batch_items']], 'updated_by' => $actorId]);
        Setting::query()->updateOrCreate(['key' => 'data.cooldown_seconds'], ['value' => ['value' => (int) $validated['cooldown_seconds']], 'updated_by' => $actorId]);

        return redirect()->route('admin.data.settings')->with('status', 'Data management settings updated.');
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:48'],
            'action' => ['required', 'in:trash,restore,purge,anonymize'],
            'preset' => ['nullable', 'string', 'max:32'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'academic_year' => ['nullable', 'string', 'max:32'],
            'batch_id' => ['nullable', 'string', 'max:36'],
            'include_open' => ['nullable', 'boolean'],
            'include_linked' => ['nullable', 'boolean'],
            'override_floor' => ['nullable', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $filter = DataFilter::fromArray($validated);
        $snapshot = $this->snapshots->build(
            categoryKey: $validated['category'],
            action: $validated['action'],
            filter: $filter,
            actorId: (int) $request->user()->id,
        );

        return response()->json($snapshot);
    }

    public function export(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:48'],
            'action' => ['required', 'in:trash,restore,purge,anonymize'],
            'preset' => ['nullable', 'string', 'max:32'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'academic_year' => ['nullable', 'string', 'max:32'],
            'batch_id' => ['nullable', 'string', 'max:36'],
        ]);

        $category = $this->registry->get($validated['category']);
        $table = $category->primaryTable();
        $filter = DataFilter::fromArray($validated);
        $query = DB::table($table);

        if ($validated['action'] === 'trash' || $validated['action'] === 'anonymize') {
            $query->whereNull('deleted_at');
            $filter->applyDateColumn($query, $table === 'activity_logs' ? 'occurred_at' : 'created_at', $category->retentionFloorDays());
        } else {
            $query->whereNotNull('deleted_at');
            if ($filter->batchId !== null) {
                $query->where('trash_batch_id', $filter->batchId);
            }
        }

        $ids = $query->pluck('id')->all();
        $batchId = (string) Str::uuid();
        $archive = $this->archives->exportTableRows($batchId, $validated['category'], $table, $ids);

        return response()->json($archive);
    }

    public function confirm(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:48'],
            'action' => ['required', 'in:trash,restore,purge,anonymize'],
            'preset' => ['nullable', 'string', 'max:32'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'academic_year' => ['nullable', 'string', 'max:32'],
            'batch_id' => ['nullable', 'string', 'max:36'],
            'include_open' => ['nullable', 'boolean'],
            'include_linked' => ['nullable', 'boolean'],
            'override_floor' => ['nullable', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:255'],
            'snapshot_hash' => ['required', 'string', 'size:64'],
            'password' => ['required', 'string'],
            'typed_phrase' => ['required', 'string', 'max:64'],
            'export_acknowledged' => ['nullable', 'boolean'],
            'archive_path' => ['nullable', 'string', 'max:500'],
            'archive_sha256' => ['nullable', 'string', 'max:64'],
        ]);

        $filter = DataFilter::fromArray($validated);
        $snapshot = $this->snapshots->build(
            categoryKey: $validated['category'],
            action: $validated['action'],
            filter: $filter,
            actorId: (int) $request->user()->id,
        );

        if (! hash_equals($validated['snapshot_hash'], $snapshot['snapshot_hash'])) {
            return response()->json([
                'message' => 'Data changed since preview. Please refresh the preview.',
            ], 409);
        }

        try {
            $issued = $this->confirmation->issueToken(
                actor: $request->user(),
                action: $validated['action'],
                category: $validated['category'],
                filter: $filter,
                snapshot: $snapshot,
                password: $validated['password'],
                typedPhrase: $validated['typed_phrase'],
                exportAcknowledged: (bool) ($validated['export_acknowledged'] ?? false),
                ip: $request->ip(),
                userAgent: $request->userAgent(),
                archivePath: $validated['archive_path'] ?? null,
                archiveSha256: $validated['archive_sha256'] ?? null,
            );

            return response()->json($issued);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function execute(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'min:32', 'max:128'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        try {
            $token = $this->confirmation->consumeToken(
                actor: $request->user(),
                rawToken: $validated['token'],
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );

            $run = $this->trashService->executeWithToken(
                actor: $request->user(),
                token: $token,
                reason: $validated['reason'],
            );

            return response()->json([
                'status' => $run->status,
                'batch_id' => $run->batch_id,
                'impact_counts' => $run->impact_counts_json,
            ]);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function runUpkeep(Request $request): RedirectResponse
    {
        $counts = $this->upkeep->run();
        $total = array_sum($counts);

        return redirect()->route('admin.data.overview')
            ->with('status', "Temporary data cleared: {$total} expired/temporary item(s) cleaned.");
    }

    public function downloadArchive(DataManagementRun $run): StreamedResponse
    {
        abort_unless($run->archive_path && Storage::disk('local')->exists($run->archive_path), 404);

        return Storage::disk('local')->download(
            $run->archive_path,
            basename($run->archive_path),
            ['Content-Type' => 'application/gzip'],
        );
    }

    public function rollover(AcademicTermService $terms): View
    {
        return view('admin.data.rollover', [
            'currentTerm' => $terms->current(),
        ]);
    }

    public function rolloverPreview(Request $request, AcademicYearRolloverService $rollover): JsonResponse
    {
        $data = $request->validate([
            'closing_year' => ['required', 'string', 'max:9'],
        ]);

        try {
            return response()->json($rollover->preview($data['closing_year'], $request->user()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function rolloverArchive(Request $request, AcademicYearRolloverService $rollover): JsonResponse
    {
        $data = $request->validate([
            'closing_year' => ['required', 'string', 'max:9'],
        ]);

        try {
            return response()->json($rollover->exportArchive($data['closing_year'], $request->user()->id));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function rolloverExecute(Request $request, AcademicYearRolloverService $rollover): JsonResponse
    {
        $data = $request->validate([
            'closing_year' => ['required', 'string', 'max:9'],
            'new_year' => ['required', 'string', 'max:9'],
            'new_semester' => ['required', 'in:1st,2nd,Midyear'],
            'categories' => ['nullable', 'array'],
            'carry_over_unclaimed' => ['nullable', 'boolean'],
            'dry_run' => ['nullable', 'boolean'],
            'archive_run_id' => ['nullable', 'integer'],
            'confirmation_phrase' => ['nullable', 'string'],
            'password' => ['nullable', 'string'],
        ]);

        try {
            return response()->json($rollover->execute($data, $request->user()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Build human-readable labels for items in a trashed batch (max 10).
     *
     * @return list<string>
     */
    private function describeBatchItems(string $table, ?string $batchId): array
    {
        $query = DB::table($table)->whereNotNull('deleted_at');
        if ($batchId !== null) {
            $query->where('trash_batch_id', $batchId);
        } else {
            $query->whereNull('trash_batch_id');
        }

        $rows = $query->limit(10)->get();

        return $rows->map(function (object $row) use ($table): string {
            return match ($table) {
                'users' => trim(($row->name ?? 'User').' ('.($row->email ?? 'no email').')'),
                'student_account_settings' => 'Student '.($row->student_number ?? '#'.$row->id),
                'applications' => 'App #'.$row->id.' — '.trim(($row->first_name ?? '').' '.($row->last_name ?? '')).' ('.($row->student_number ?? '—').')',
                'application_documents' => ($row->type ?? 'doc').': '.($row->original_name ?? '#'.$row->id),
                'enrollment_records' => ($row->student_number ?? '#'.$row->id).' — '.trim(($row->first_name ?? '').' '.($row->last_name ?? '')),
                'enrollment_imports' => 'CSV: '.($row->filename ?? '#'.$row->id),
                'message_threads' => 'Conversation: '.($row->subject ?? '#'.$row->id),
                'messages' => 'Message #'.$row->id,
                'notification_logs' => ($row->template ?? 'notification').' ('.($row->status ?? '—').')',
                'notifications' => 'In-app notification #'.$row->id,
                'data_subject_requests' => 'Privacy request #'.$row->id.' ('.($row->type ?? '—').')',
                'activity_logs' => 'Log #'.$row->id.': '.($row->action ?? 'event'),
                default => "{$table} #{$row->id}",
            };
        })->values()->all();
    }
}
