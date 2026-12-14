<?php

namespace App\Http\Controllers;

use App\Enums\ImportOperation;
use App\Enums\ImportRowAction;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\EnrollmentImport;
use App\Models\EnrollmentImportRow;
use App\Models\EnrollmentRecord;
use App\Models\ImportMappingProfile;
use App\Services\Records\EnrollmentNormalizationService;
use App\Services\Records\RecordsImportService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecordsImportController extends Controller
{
    public function __construct(
        private readonly RecordsImportService $importService,
        private readonly EnrollmentNormalizationService $norm,
    ) {}

    public function index(Request $request): View
    {
        $role = $request->user()->isAdmin() ? 'admin' : 'registrar';
        $activeImport = null;

        if ($request->filled('import')) {
            $activeImport = EnrollmentImport::query()->find((int) $request->query('import'));
        }
        if ($activeImport === null) {
            $activeImport = EnrollmentImport::query()
                ->whereIn('status', ['uploaded', 'previewed'])
                ->latest('id')
                ->first();
        }

        $headers = [];
        $suggestedMapping = [];
        $sampleRows = collect();
        $conflictRows = collect();
        $missingCount = 0;

        if ($activeImport !== null && $activeImport->status === 'uploaded') {
            $headers = $this->importService->readCsvHeaders($activeImport);
            $defaultProfile = ImportMappingProfile::query()->where('is_default', true)->latest('id')->first();
            $suggestedMapping = $defaultProfile !== null
                ? array_merge($this->norm->suggestMapping($headers), array_intersect_key($defaultProfile->mapping, array_flip($headers)))
                : $this->norm->suggestMapping($headers);
        } elseif ($activeImport !== null && $activeImport->status === 'previewed') {
            $sampleRows = EnrollmentImportRow::query()
                ->where('import_id', $activeImport->id)
                ->limit(15)
                ->get();
            $conflictRows = EnrollmentImportRow::query()
                ->where('import_id', $activeImport->id)
                ->where('action', ImportRowAction::Conflict->value)
                ->limit(25)
                ->get();
            $missingCount = $activeImport->counts_missing_from_file;
        }

        return view('registrar.records', [
            'role' => $role,
            'activeImport' => $activeImport,
            'headers' => $headers,
            'suggestedMapping' => $suggestedMapping,
            'sampleRows' => $sampleRows,
            'conflictRows' => $conflictRows,
            'missingCount' => $missingCount,
            'norm' => $this->norm,
            'freshness' => $this->importService->freshnessInfo(),
            'imports' => EnrollmentImport::query()->with('importer:id,name')->latest('id')->limit(12)->get(),
            'importHistoryLogs' => ActivityLog::query()
                ->where('action', 'like', 'records.%')
                ->with('actor:id,name,role')
                ->latest('id')
                ->limit(20)
                ->get(),
            'applications' => Application::query()->latest('submitted_at')->paginate(15),
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt'],
            'operation' => ['required', 'in:add_new,update,sync,remove'],
            'remove_target_status' => ['nullable', 'in:graduated,withdrawn,inactive'],
            'note' => ['nullable', 'string', 'max:400'],
            'allow_same_file' => ['nullable', 'boolean'],
            'same_file_reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $import = $this->importService->storeUpload(
                file: $request->file('csv'),
                actor: $request->user(),
                operation: ImportOperation::from($data['operation']),
                removeTargetStatus: $data['remove_target_status'] ?? null,
                note: $data['note'] ?? null,
                allowSameFile: (bool) ($data['allow_same_file'] ?? false),
                sameFileReason: $data['same_file_reason'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withErrors(['csv' => $e->getMessage()]);
        }

        $routePrefix = $request->user()->isAdmin() ? 'admin' : 'registrar';

        return redirect()->route("{$routePrefix}.records", ['import' => $import->id])
            ->with('status', 'CSV uploaded. Confirm the column mapping below to preview.');
    }

    public function stage(Request $request, EnrollmentImport $import): RedirectResponse
    {
        $data = $request->validate([
            'mapping' => ['required', 'array'],
            'profile_name' => ['nullable', 'string', 'max:120'],
            'save_default_mapping' => ['nullable', 'boolean'],
        ]);

        try {
            $this->importService->saveMappingAndStage(
                import: $import,
                mapping: $data['mapping'],
                actor: $request->user(),
                profileName: $data['profile_name'] ?? null,
                saveAsDefault: (bool) ($data['save_default_mapping'] ?? false),
            );
        } catch (DomainException $e) {
            return back()->withErrors(['mapping' => $e->getMessage()]);
        }

        $routePrefix = $request->user()->isAdmin() ? 'admin' : 'registrar';

        return redirect()->route("{$routePrefix}.records", ['import' => $import->id])
            ->with('status', 'Preview generated. Nothing has been saved to official records yet.');
    }

    public function confirm(Request $request, EnrollmentImport $import): RedirectResponse
    {
        $data = $request->validate([
            'conflict_resolution' => ['nullable', 'in:keep_mine,use_csv'],
            'typed_confirm' => ['nullable', 'string', 'max:32'],
            'sync_override' => ['nullable', 'boolean'],
            'sync_override_reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->importService->confirmAndApply(
                import: $import,
                actor: $request->user(),
                conflictResolution: $data['conflict_resolution'] ?? 'keep_mine',
                typedConfirm: $data['typed_confirm'] ?? null,
                syncOverride: (bool) ($data['sync_override'] ?? false),
                syncOverrideReason: $data['sync_override_reason'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withErrors(['confirm' => $e->getMessage()]);
        }

        $routePrefix = $request->user()->isAdmin() ? 'admin' : 'registrar';

        return redirect()->route("{$routePrefix}.records")
            ->with('status', 'Enrollment import confirmed and applied.');
    }

    public function rollback(Request $request, EnrollmentImport $import): RedirectResponse
    {
        try {
            $blocked = $this->importService->rollbackLatest($import, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['rollback' => $e->getMessage()]);
        }

        if ($blocked !== []) {
            return back()->withErrors([
                'rollback' => 'Rollback blocked because these student numbers already have applications: '.implode(', ', array_slice($blocked, 0, 10)),
            ]);
        }

        return back()->with('status', "Import #{$import->id} was rolled back.");
    }

    public function manualEdit(Request $request, EnrollmentRecord $record): RedirectResponse
    {
        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'program' => ['required', 'string', 'max:180'],
            'sex' => ['nullable', 'in:Male,Female'],
            'blood_type' => ['nullable', 'string', 'max:16'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_contact' => ['nullable', 'string', 'max:32'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $reason = $data['reason'];
        unset($data['reason']);

        $this->importService->manualEditRecord($record, $data, $request->user(), $reason);

        return back()->with('status', "Manual update saved for {$record->student_number}.");
    }

    public function errorsCsv(EnrollmentImport $import): StreamedResponse
    {
        return $this->importService->streamErrorCsv($import);
    }

    public function templateCsv(): StreamedResponse
    {
        return $this->importService->streamTemplateCsv();
    }

    public function destroy(Request $request, EnrollmentImport $import): RedirectResponse
    {
        $filename = $import->filename;
        $this->importService->deleteImport($import, $request->user());

        return back()->with('status', "Import \"{$filename}\" deleted and logged to history.");
    }
}
