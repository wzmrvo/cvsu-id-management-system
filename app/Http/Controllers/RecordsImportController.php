<?php

namespace App\Http\Controllers;

use App\Enums\ImportOperation;
use App\Enums\ImportRowAction;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\DataManagementRun;
use App\Models\EnrollmentImport;
use App\Models\EnrollmentImportRow;
use App\Models\EnrollmentRecord;
use App\Models\ImportMappingProfile;
use App\Services\ActivityLogger;
use App\Services\Records\EnrollmentNormalizationService;
use App\Services\Records\RecordsImportService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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

        $search = trim($request->string('q')->toString());
        $recordsQuery = EnrollmentRecord::query()->orderBy('last_name')->orderBy('first_name');
        if ($search !== '') {
            $recordsQuery->where(function ($q) use ($search): void {
                $q->where('student_number', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('program', 'like', "%{$search}%")
                    ->orWhere('academic_year', 'like', "%{$search}%");
            });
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
            'records' => $recordsQuery->paginate(25, ['*'], 'records_page')->withQueryString(),
            'search' => $search,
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

    public function manualStore(Request $request): RedirectResponse
    {
        $normResult = $this->norm->normalizeStudentNumber((string) $request->input('student_number', ''));
        if (! empty($normResult['errors']) || empty($normResult['value'])) {
            return back()->withInput()->withErrors(['student_number' => $normResult['errors'][0] ?? 'Invalid student number.']);
        }
        $request->merge(['student_number' => $normResult['value']]);

        $data = $request->validate([
            'student_number' => [
                'required',
                'string',
                'max:32',
                Rule::unique('enrollment_records', 'student_number')->whereNull('deleted_at'),
            ],
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'program' => ['required', 'string', 'max:180'],
            'year_level' => ['nullable', 'string', 'max:32'],
            'section' => ['nullable', 'string', 'max:32'],
            'academic_year' => ['nullable', 'string', 'max:32'],
            'semester' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'sex' => ['nullable', 'in:Male,Female'],
            'blood_type' => ['nullable', 'string', 'max:16'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_contact' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $blood = $this->norm->normalizeBloodType((string) ($data['blood_type'] ?? ''));

        $record = EnrollmentRecord::query()->create([
            'student_number' => $data['student_number'],
            'last_name' => trim($data['last_name']),
            'first_name' => trim($data['first_name']),
            'middle_name' => $this->norm->normalizeMiddleName((string) ($data['middle_name'] ?? '')),
            'program' => trim($data['program']),
            'year_level' => ($data['year_level'] ?? null) ?: null,
            'section' => ($data['section'] ?? null) ?: null,
            'academic_year' => ($data['academic_year'] ?? null) ?: null,
            'semester' => ($data['semester'] ?? null) ?: null,
            'email' => ! empty($data['email']) ? strtolower(trim((string) $data['email'])) : null,
            'sex' => ($data['sex'] ?? null) ?: null,
            'blood_type' => $blood['value'],
            'guardian_name' => ! empty($data['guardian_name']) ? trim((string) $data['guardian_name']) : null,
            'guardian_contact' => $this->norm->normalizePhone((string) ($data['guardian_contact'] ?? '')),
            'address' => ! empty($data['address']) ? trim((string) $data['address']) : null,
            'source' => 'manual',
            'source_hash' => hash('sha256', $data['student_number'].'|'.now()->toIso8601String()),
            'last_seen_at' => now(),
        ]);

        app(ActivityLogger::class)->log('records.manual_added', $request->user(), $record, [
            'student_number' => $record->student_number,
        ]);

        return back()->with('status', "Student record {$record->student_number} added.");
    }

    public function manualEdit(Request $request, EnrollmentRecord $record): RedirectResponse
    {
        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'program' => ['required', 'string', 'max:180'],
            'year_level' => ['nullable', 'string', 'max:32'],
            'section' => ['nullable', 'string', 'max:32'],
            'academic_year' => ['nullable', 'string', 'max:32'],
            'semester' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'sex' => ['nullable', 'in:Male,Female'],
            'blood_type' => ['nullable', 'string', 'max:16'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_contact' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = trim((string) ($data['reason'] ?? '')) ?: 'Updated in live records table';
        unset($data['reason']);

        $this->importService->manualEditRecord($record, $data, $request->user(), $reason);

        return back()->with('status', "Record updated for {$record->student_number}.");
    }

    public function destroyRecord(Request $request, EnrollmentRecord $record): RedirectResponse
    {
        $batchId = (string) Str::uuid();
        $now = now();

        DB::transaction(function () use ($record, $request, $batchId, $now): void {
            DB::table('enrollment_records')->where('id', $record->id)->update([
                'deleted_at' => $now,
                'deleted_by' => $request->user()->id,
                'deleted_reason' => 'Deleted from live student records',
                'trash_batch_id' => $batchId,
            ]);

            DataManagementRun::query()->create([
                'batch_id' => $batchId,
                'actor_id' => $request->user()->id,
                'actor_role' => $request->user()->role?->value ?? 'registrar',
                'action' => 'trash',
                'category' => 'student_records',
                'filters_json' => ['enrollment_record_id' => $record->id],
                'impact_counts_json' => ['enrollment_records' => 1],
                'status' => 'completed',
                'reason' => 'Deleted from live student records',
                'started_at' => $now,
                'finished_at' => $now,
                'created_at' => $now,
            ]);

            app(ActivityLogger::class)->log('records.manual_deleted', $request->user(), null, [
                'student_number' => $record->student_number,
                'batch_id' => $batchId,
            ]);
        });

        return back()->with('status', "Student record {$record->student_number} moved to Trash.");
    }

    public function exportCsv(): StreamedResponse
    {
        $filename = 'cvsu-live-student-records-'.now('Asia/Manila')->format('Y-m-d').'.csv';
        $headers = [
            'student_number',
            'last_name',
            'first_name',
            'middle_name',
            'program',
            'year_level',
            'section',
            'academic_year',
            'semester',
            'email',
            'sex',
            'blood_type',
            'guardian_name',
            'guardian_contact',
            'address',
        ];

        $escapeFormula = static function (?string $value): string {
            $str = (string) ($value ?? '');
            if ($str !== '' && preg_match('/^[=+\-@]/', $str) === 1) {
                return "'".$str;
            }

            return $str;
        };

        return response()->streamDownload(function () use ($headers, $escapeFormula): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, $headers);
            EnrollmentRecord::query()
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->chunk(500, function ($rows) use ($out, $headers, $escapeFormula): void {
                    foreach ($rows as $row) {
                        $line = [];
                        foreach ($headers as $col) {
                            $line[] = $escapeFormula($row->{$col} ?? null);
                        }
                        fputcsv($out, $line);
                    }
                });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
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
