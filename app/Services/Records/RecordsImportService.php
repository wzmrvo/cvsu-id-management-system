<?php

namespace App\Services\Records;

use App\Enums\ImportOperation;
use App\Jobs\ApplyEnrollmentImportJob;
use App\Jobs\StageEnrollmentImportJob;
use App\Models\Application;
use App\Models\DataManagementRun;
use App\Models\EnrollmentImport;
use App\Models\EnrollmentImportRow;
use App\Models\EnrollmentRecord;
use App\Models\EnrollmentRecordChange;
use App\Models\ImportMappingProfile;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DataManagement\FileTrashService;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecordsImportService
{
    public function __construct(
        private readonly EnrollmentNormalizationService $norm,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function storeUpload(
        UploadedFile $file,
        User $actor,
        ImportOperation $operation,
        ?string $removeTargetStatus = null,
        ?string $note = null,
        bool $allowSameFile = false,
        ?string $sameFileReason = null,
    ): EnrollmentImport {
        $maxMb = (int) (Setting::getValue('records.max_file_mb', ['value' => 10])['value'] ?? 10);
        if ($file->getSize() > $maxMb * 1024 * 1024) {
            throw new DomainException("CSV file exceeds the maximum allowed size of {$maxMb} MB.");
        }

        $sha256 = hash_file('sha256', $file->getRealPath());
        if ($sha256 === false) {
            throw new DomainException('Unable to read uploaded CSV file.');
        }

        $duplicateImport = EnrollmentImport::query()
            ->where('file_sha256', $sha256)
            ->where('operation', $operation->value)
            ->whereIn('status', ['previewed', 'queued', 'processing', 'completed'])
            ->exists();

        if ($duplicateImport && (! $allowSameFile || trim((string) $sameFileReason) === '')) {
            throw new DomainException('This exact file was already imported for the same operation. Tick "Import again" and provide a reason to proceed.');
        }

        if ($operation === ImportOperation::Remove && ! in_array($removeTargetStatus, ['graduated', 'withdrawn', 'inactive'], true)) {
            throw new DomainException('Please choose a valid target status (graduated, withdrawn, or inactive) for the Remove operation.');
        }

        $storedName = 'enrollment-imports/'.Str::ulid().'.csv';
        Storage::disk('local')->putFileAs('enrollment-imports', $file, basename($storedName));

        $import = EnrollmentImport::query()->create([
            'filename' => basename($file->getClientOriginalName()),
            'operation' => $operation,
            'file_sha256' => $sha256,
            'stored_path' => $storedName,
            'status' => 'uploaded',
            'dry_run' => false,
            'remove_target_status' => $operation === ImportOperation::Remove ? $removeTargetStatus : null,
            'note' => $note ?: $sameFileReason,
            'imported_by' => $actor->id,
        ]);

        $this->activityLogger->log('records.import_uploaded', $actor, $import, [
            'operation' => $operation->value,
        ]);

        return $import;
    }

    /**
     * @return list<string>
     */
    public function readCsvHeaders(EnrollmentImport $import): array
    {
        if ($import->stored_path === null || ! Storage::disk('local')->exists($import->stored_path)) {
            return [];
        }

        $handle = fopen(Storage::disk('local')->path($import->stored_path), 'rb');
        if ($handle === false) {
            return [];
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return [];
        }

        $delimiter = $this->norm->detectDelimiter($firstLine);
        rewind($handle);
        $headerRow = fgetcsv($handle, 0, $delimiter);
        fclose($handle);

        if ($headerRow === false) {
            return [];
        }

        return array_values(array_map(fn (?string $h): string => $this->norm->stripBom((string) $h), $headerRow));
    }

    /**
     * @param  array<string, string>  $mapping
     */
    public function saveMappingAndStage(
        EnrollmentImport $import,
        array $mapping,
        User $actor,
        ?string $profileName = null,
        bool $saveAsDefault = false,
    ): void {
        $mappedTargets = array_values(array_filter($mapping, fn (string $v): bool => $v !== 'ignore' && $v !== ''));
        $required = $import->operation === ImportOperation::Remove
            ? ['student_number']
            : ['student_number', 'last_name', 'first_name', 'program'];

        foreach ($required as $req) {
            if (! in_array($req, $mappedTargets, true)) {
                throw new DomainException("Column mapping is missing required system field: {$req}.");
            }
        }

        if ($saveAsDefault) {
            ImportMappingProfile::query()->update(['is_default' => false]);
            $profile = ImportMappingProfile::query()->create([
                'name' => trim((string) $profileName) ?: 'Default CvSU Mapping',
                'mapping' => $mapping,
                'is_default' => true,
                'created_by' => $actor->id,
            ]);
            $import->update(['mapping_profile_id' => $profile->id]);
        }

        $import->update(['status' => 'staged']);
        StageEnrollmentImportJob::dispatch($import->id, $mapping);
    }

    public function confirmAndApply(
        EnrollmentImport $import,
        User $actor,
        string $conflictResolution = 'keep_mine',
        ?string $typedConfirm = null,
        bool $syncOverride = false,
        ?string $syncOverrideReason = null,
    ): void {
        if ($import->status !== 'previewed') {
            throw new DomainException('This import must be previewed before it can be confirmed.');
        }

        if ($import->operation === ImportOperation::Sync) {
            if (strtoupper(trim((string) $typedConfirm)) !== 'SYNC') {
                throw new DomainException('Sync requires typing SYNC to confirm.');
            }

            $existingTotal = EnrollmentRecord::query()->count();
            $threshold = (int) (Setting::getValue('records.sync_missing_block_percent', ['value' => 30])['value'] ?? 30);
            if ($existingTotal > 0 && $import->counts_missing_from_file > 0) {
                $missingPct = ($import->counts_missing_from_file / $existingTotal) * 100;
                if ($missingPct > $threshold && (! $syncOverride || trim((string) $syncOverrideReason) === '')) {
                    throw new DomainException("Sync would mark {$import->counts_missing_from_file} records ({$threshold}%+ threshold) as missing. Tick the override checkbox with a reason to proceed.");
                }
            }
        }

        $import->update([
            'status' => 'queued',
            'confirmed_by' => $actor->id,
            'confirmed_at' => now(),
            'note' => $syncOverrideReason ?: $import->note,
        ]);

        $this->activityLogger->log('records.import_confirmed', $actor, $import, [
            'operation' => $import->operation->value,
            'rows_total' => $import->rows_total,
            'counts_new' => $import->counts_new,
            'counts_updated' => $import->counts_updated,
        ]);

        ApplyEnrollmentImportJob::dispatch($import->id, $actor->id, $conflictResolution);
    }

    /**
     * @return list<string> Blocking student numbers if rollback is disallowed; empty when rolled back.
     */
    public function rollbackLatest(EnrollmentImport $import, User $actor): array
    {
        $latest = EnrollmentImport::query()
            ->where('status', 'completed')
            ->latest('id')
            ->first();

        if ($latest === null || $latest->id !== $import->id) {
            throw new DomainException('Only the latest completed import can be rolled back.');
        }

        $changes = EnrollmentRecordChange::query()
            ->where('import_id', $import->id)
            ->with('enrollmentRecord')
            ->get();

        $affectedNumbers = $changes
            ->map(fn (EnrollmentRecordChange $c): ?string => $c->enrollmentRecord?->student_number)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($affectedNumbers !== []) {
            $blocked = Application::query()
                ->whereIn('student_number', $affectedNumbers)
                ->pluck('student_number')
                ->unique()
                ->values()
                ->all();

            if ($blocked !== []) {
                return $blocked;
            }
        }

        DB::transaction(function () use ($changes, $import, $actor): void {
            foreach ($changes as $change) {
                $record = $change->enrollmentRecord;
                if ($record === null) {
                    continue;
                }

                if ($change->action === 'create') {
                    $record->delete();
                } elseif ($change->action === 'update' && is_array($change->before)) {
                    $record->update($change->before);
                }
            }

            $import->update([
                'status' => 'rolled_back',
                'rolled_back_by' => $actor->id,
                'rolled_back_at' => now(),
            ]);
        });

        $this->activityLogger->log('records.import_rolled_back', $actor, $import, [
            'changes_reverted' => $changes->count(),
        ]);

        return [];
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function manualEditRecord(EnrollmentRecord $record, array $fields, User $actor, string $reason): void
    {
        $editable = ['last_name', 'first_name', 'middle_name', 'program', 'year_level', 'section', 'academic_year', 'semester', 'email', 'sex', 'blood_type', 'guardian_name', 'guardian_contact', 'address'];
        $before = [];
        $after = [];
        $manualFields = $record->manual_fields ?? [];

        foreach ($editable as $field) {
            if (! array_key_exists($field, $fields)) {
                continue;
            }

            $newVal = $fields[$field];
            if ($field === 'guardian_contact') {
                $newVal = $this->norm->normalizePhone((string) $newVal);
            } elseif ($field === 'middle_name') {
                $newVal = $this->norm->normalizeMiddleName((string) $newVal);
            } elseif ($field === 'blood_type') {
                $blood = $this->norm->normalizeBloodType((string) $newVal);
                $newVal = $blood['value'];
            } else {
                $newVal = $this->norm->normalizeWhitespace((string) $newVal) ?: null;
            }

            if ((string) $record->{$field} !== (string) $newVal) {
                $before[$field] = $record->{$field};
                $after[$field] = $newVal;
                $record->{$field} = $newVal;
                if (! in_array($field, $manualFields, true)) {
                    $manualFields[] = $field;
                }
            }
        }

        if ($after === []) {
            return;
        }

        DB::transaction(function () use ($record, $manualFields, $before, $after, $actor): void {
            $record->source = 'manual';
            $record->manual_fields = $manualFields;
            $record->save();

            EnrollmentRecordChange::query()->create([
                'import_id' => null,
                'enrollment_record_id' => $record->id,
                'action' => 'update',
                'before' => $before,
                'after' => $after,
                'source' => 'manual',
                'created_by' => $actor->id,
            ]);
        });

        $this->activityLogger->log('records.manual_edit', $actor, $record, [
            'fields' => array_keys($after),
            'reason' => $reason,
        ]);
    }

    /**
     * @return array{lastImportAt: ?Carbon, isStale: bool, staleDays: int}
     */
    public function freshnessInfo(): array
    {
        $last = EnrollmentImport::query()
            ->where('status', 'completed')
            ->latest('confirmed_at')
            ->first();

        $staleDays = (int) (Setting::getValue('records.stale_after_days', ['value' => 30])['value'] ?? 30);
        $lastAt = $last?->confirmed_at ?? $last?->updated_at;
        $isStale = $lastAt === null || $lastAt->lt(now()->subDays($staleDays));

        return [
            'lastImportAt' => $lastAt,
            'isStale' => $isStale,
            'staleDays' => $staleDays,
        ];
    }

    public function streamErrorCsv(EnrollmentImport $import): StreamedResponse
    {
        return response()->streamDownload(function () use ($import): void {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['row_number', 'field', 'message']);

            EnrollmentImportRow::query()
                ->where('import_id', $import->id)
                ->whereIn('action', ['invalid', 'duplicate', 'skip'])
                ->orderBy('row_number')
                ->chunkById(200, function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        foreach ($row->errors ?? [] as $err) {
                            fputcsv($out, [
                                $row->row_number,
                                $err['field'] ?? 'row',
                                $err['message'] ?? 'Validation issue',
                            ]);
                        }
                    }
                });

            fclose($out);
        }, "import-{$import->id}-errors.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function streamTemplateCsv(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'wb');
            fputcsv($out, [
                'student_number', 'last_name', 'first_name', 'middle_name',
                'program', 'sex', 'blood_type', 'guardian_name', 'guardian_contact',
            ]);
            fclose($out);
        }, 'cvsu-records-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function deleteImport(EnrollmentImport $import, User $actor): void
    {
        $filename = $import->filename;
        $operation = $import->operation?->value ?? 'sync';
        $batchId = (string) Str::uuid();
        $now = now();

        DB::transaction(function () use ($import, $actor, $batchId, $now): void {
            if ($import->stored_path !== null) {
                app(FileTrashService::class)->moveToTrash(
                    batchId: $batchId,
                    sourceTable: 'enrollment_imports',
                    sourceId: (int) $import->id,
                    disk: 'local',
                    originalPath: $import->stored_path,
                    mimeType: 'text/csv',
                );
            }

            EnrollmentRecord::query()->where('import_id', $import->id)->update(['import_id' => null]);
            EnrollmentRecord::query()->where('last_import_id', $import->id)->update(['last_import_id' => null]);
            EnrollmentRecord::query()->where('first_seen_import_id', $import->id)->update(['first_seen_import_id' => null]);

            DB::table('enrollment_imports')->where('id', $import->id)->update([
                'deleted_at' => $now,
                'deleted_by' => $actor->id,
                'deleted_reason' => 'Deleted from records import history',
                'trash_batch_id' => $batchId,
            ]);

            DataManagementRun::query()->create([
                'batch_id' => $batchId,
                'actor_id' => $actor->id,
                'actor_role' => $actor->role?->value ?? 'registrar',
                'action' => 'trash',
                'category' => 'student_records',
                'filters_json' => ['import_id' => $import->id],
                'impact_counts_json' => ['enrollment_imports' => 1],
                'status' => 'completed',
                'reason' => 'Deleted from records import history',
                'started_at' => $now,
                'finished_at' => $now,
                'created_at' => $now,
            ]);
        });

        $this->activityLogger->log('records.import_deleted', $actor, null, [
            'filename' => $filename,
            'operation' => $operation,
            'batch_id' => $batchId,
        ]);
    }
}
