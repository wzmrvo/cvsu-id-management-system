<?php

namespace App\Jobs;

use App\Enums\ImportOperation;
use App\Enums\ImportRowAction;
use App\Models\EnrollmentImport;
use App\Models\EnrollmentImportRow;
use App\Models\EnrollmentRecord;
use App\Models\Setting;
use App\Services\Records\EnrollmentNormalizationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class StageEnrollmentImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly int $importId,
        public readonly array $columnMapping,
    ) {}

    public function handle(EnrollmentNormalizationService $norm): void
    {
        $import = EnrollmentImport::query()->find($this->importId);
        if ($import === null || $import->stored_path === null) {
            return;
        }

        $fullPath = Storage::disk('local')->path($import->stored_path);
        $handle = fopen($fullPath, 'rb');
        if ($handle === false) {
            $import->update(['status' => 'failed', 'errors' => ['Unable to read stored CSV file.']]);

            return;
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            $import->update(['status' => 'failed', 'errors' => ['CSV file is empty.']]);

            return;
        }

        $delimiter = $norm->detectDelimiter($firstLine);
        rewind($handle);

        $headerRow = fgetcsv($handle, 0, $delimiter);
        if ($headerRow === false) {
            fclose($handle);
            $import->update(['status' => 'failed', 'errors' => ['CSV header row is missing.']]);

            return;
        }

        $headers = array_map(fn (?string $h): string => $norm->stripBom((string) $h), $headerRow);
        $maxRows = (int) (Setting::getValue('records.max_rows', ['value' => 20000])['value'] ?? 20000);

        EnrollmentImportRow::query()->where('import_id', $import->id)->delete();

        $operation = $import->operation ?? ImportOperation::Sync;
        $seenNumbers = [];
        $chunk = [];
        $rowNumber = 1;
        $counts = [
            'total' => 0,
            'new' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'invalid' => 0,
            'duplicate' => 0,
            'conflicts' => 0,
            'removed' => 0,
        ];

        while (($cols = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rowNumber++;
            if ($cols === [null] || $cols === [] || collect($cols)->every(fn ($c): bool => trim((string) $c) === '')) {
                continue;
            }

            if ($counts['total'] >= $maxRows) {
                break;
            }

            $counts['total']++;
            $raw = [];
            foreach ($headers as $idx => $csvHeader) {
                $targetField = $this->columnMapping[$csvHeader] ?? 'ignore';
                if ($targetField !== 'ignore' && $targetField !== '') {
                    $raw[$targetField] = $cols[$idx] ?? null;
                }
            }

            $staged = $this->classifyRow($rowNumber, $raw, $operation, $seenNumbers, $norm);
            $chunk[] = $staged;

            match ($staged['action']) {
                ImportRowAction::Create->value => $counts['new']++,
                ImportRowAction::Update->value => $counts['updated']++,
                ImportRowAction::Unchanged->value => $counts['unchanged']++,
                ImportRowAction::Invalid->value => $counts['invalid']++,
                ImportRowAction::Duplicate->value => $counts['duplicate']++,
                ImportRowAction::Conflict->value => $counts['conflicts']++,
                ImportRowAction::Remove->value => $counts['removed']++,
                default => null,
            };

            if (count($chunk) >= 500) {
                $this->insertChunk($chunk);
                $chunk = [];
            }
        }

        fclose($handle);

        if ($chunk !== []) {
            $this->insertChunk($chunk);
        }

        $missingCount = 0;
        if ($operation === ImportOperation::Sync && $seenNumbers !== []) {
            $missingCount = EnrollmentRecord::query()
                ->whereNotIn('student_number', array_keys($seenNumbers))
                ->count();
        } elseif ($operation === ImportOperation::Sync) {
            $missingCount = EnrollmentRecord::query()->count();
        }

        $import->update([
            'status' => 'previewed',
            'rows_total' => $counts['total'],
            'rows_ok' => $counts['new'] + $counts['updated'] + $counts['unchanged'] + $counts['removed'],
            'rows_failed' => $counts['invalid'] + $counts['duplicate'],
            'counts_new' => $counts['new'],
            'counts_updated' => $counts['updated'],
            'counts_unchanged' => $counts['unchanged'],
            'counts_invalid' => $counts['invalid'],
            'counts_duplicate_in_file' => $counts['duplicate'],
            'counts_conflicts' => $counts['conflicts'],
            'counts_missing_from_file' => $missingCount,
            'counts_removed' => $counts['removed'],
            'previewed_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<string, true>  $seenNumbers
     * @return array<string, mixed>
     */
    private function classifyRow(
        int $rowNumber,
        array $raw,
        ImportOperation $operation,
        array &$seenNumbers,
        EnrollmentNormalizationService $norm,
    ): array {
        $snCheck = $norm->normalizeStudentNumber($raw['student_number'] ?? null);
        $studentNumber = $snCheck['value'];
        $errors = $snCheck['errors'];
        $warnings = $snCheck['warnings'];

        if ($studentNumber !== '' && isset($seenNumbers[$studentNumber])) {
            return [
                'import_id' => $this->importId,
                'row_number' => $rowNumber,
                'student_number' => $studentNumber,
                'normalized' => ['warnings' => $warnings],
                'action' => ImportRowAction::Duplicate->value,
                'errors' => [['field' => 'student_number', 'message' => 'Duplicate student number in uploaded file.']],
                'applied' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($studentNumber !== '') {
            $seenNumbers[$studentNumber] = true;
        }

        $normalized = [
            'student_number' => $studentNumber,
            'warnings' => $warnings,
        ];

        if ($operation === ImportOperation::Remove) {
            if ($errors !== []) {
                return $this->invalidRow($rowNumber, $studentNumber, $normalized, 'student_number', $errors[0]);
            }

            $existing = EnrollmentRecord::query()->where('student_number', $studentNumber)->first();
            if ($existing === null) {
                return [
                    'import_id' => $this->importId,
                    'row_number' => $rowNumber,
                    'student_number' => $studentNumber,
                    'normalized' => $normalized,
                    'action' => ImportRowAction::Skip->value,
                    'errors' => [['field' => 'student_number', 'message' => 'Student number not found in master list.']],
                    'applied' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            return [
                'import_id' => $this->importId,
                'row_number' => $rowNumber,
                'student_number' => $studentNumber,
                'normalized' => $normalized,
                'action' => ImportRowAction::Remove->value,
                'errors' => [],
                'applied' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $lastName = $norm->normalizeWhitespace($raw['last_name'] ?? null);
        $firstName = $norm->normalizeWhitespace($raw['first_name'] ?? null);
        $program = $norm->normalizeWhitespace($raw['program'] ?? null);
        $middleName = $norm->normalizeMiddleName($raw['middle_name'] ?? null);
        $sex = $norm->normalizeSex($raw['sex'] ?? null);
        $bloodCheck = $norm->normalizeBloodType($raw['blood_type'] ?? null);
        $guardianName = $norm->normalizeWhitespace($raw['guardian_name'] ?? null) ?: null;
        $guardianContact = $norm->normalizePhone($raw['guardian_contact'] ?? null);

        $rowErrors = [];
        foreach ($errors as $err) {
            $rowErrors[] = ['field' => 'student_number', 'message' => $err];
        }
        if ($lastName === '') {
            $rowErrors[] = ['field' => 'last_name', 'message' => 'Last name is required.'];
        }
        if ($firstName === '') {
            $rowErrors[] = ['field' => 'first_name', 'message' => 'First name is required.'];
        }
        if ($program === '') {
            $rowErrors[] = ['field' => 'program', 'message' => 'Program is required.'];
        }
        if (! $bloodCheck['valid']) {
            $rowErrors[] = ['field' => 'blood_type', 'message' => 'Invalid blood type (allowed: A+, A-, B+, B-, AB+, AB-, O+, O-).'];
        }

        $normalized = array_merge($normalized, [
            'last_name' => $lastName,
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'program' => $program,
            'sex' => $sex,
            'blood_type' => $bloodCheck['value'],
            'guardian_name' => $guardianName,
            'guardian_contact' => $guardianContact,
            'academic_year' => $norm->normalizeWhitespace($raw['academic_year'] ?? null) ?: null,
            'semester' => $norm->normalizeWhitespace($raw['semester'] ?? null) ?: null,
            'year_level' => $norm->normalizeWhitespace($raw['year_level'] ?? null) ?: null,
            'section' => $norm->normalizeWhitespace($raw['section'] ?? null) ?: null,
            'email' => ($e = strtolower($norm->normalizeWhitespace($raw['email'] ?? null))) !== '' ? $e : null,
            'address' => $norm->normalizeWhitespace($raw['address'] ?? null) ?: null,
        ]);

        if ($rowErrors !== []) {
            return [
                'import_id' => $this->importId,
                'row_number' => $rowNumber,
                'student_number' => $studentNumber,
                'normalized' => $normalized,
                'action' => ImportRowAction::Invalid->value,
                'errors' => $rowErrors,
                'applied' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $existing = EnrollmentRecord::query()->where('student_number', $studentNumber)->first();

        if ($existing === null) {
            if ($operation === ImportOperation::Update) {
                return [
                    'import_id' => $this->importId,
                    'row_number' => $rowNumber,
                    'student_number' => $studentNumber,
                    'normalized' => $normalized,
                    'action' => ImportRowAction::Skip->value,
                    'errors' => [['field' => 'student_number', 'message' => 'Not found in existing records (Update mode skips new records).']],
                    'applied' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            return [
                'import_id' => $this->importId,
                'row_number' => $rowNumber,
                'student_number' => $studentNumber,
                'normalized' => $normalized,
                'action' => ImportRowAction::Create->value,
                'errors' => [],
                'applied' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($operation === ImportOperation::AddNew) {
            return [
                'import_id' => $this->importId,
                'row_number' => $rowNumber,
                'student_number' => $studentNumber,
                'normalized' => $normalized,
                'action' => ImportRowAction::Skip->value,
                'errors' => [],
                'applied' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $manualFields = $existing->manual_fields ?? [];
        $compareFields = ['last_name', 'first_name', 'middle_name', 'program', 'sex', 'blood_type', 'guardian_name', 'guardian_contact'];
        $diff = false;
        $conflicts = [];

        foreach ($compareFields as $field) {
            $oldVal = $existing->{$field};
            $newVal = $normalized[$field] ?? null;

            $equal = $field === 'middle_name'
                ? $norm->middleNamesEqual($oldVal, $newVal)
                : ((string) $oldVal === (string) $newVal);

            if (! $equal) {
                if (in_array($field, $manualFields, true)) {
                    $conflicts[$field] = ['mine' => $oldVal, 'csv' => $newVal];
                } else {
                    $diff = true;
                }
            }
        }

        if ($conflicts !== []) {
            $normalized['conflicts'] = $conflicts;

            return [
                'import_id' => $this->importId,
                'row_number' => $rowNumber,
                'student_number' => $studentNumber,
                'normalized' => $normalized,
                'action' => ImportRowAction::Conflict->value,
                'errors' => [],
                'applied' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        return [
            'import_id' => $this->importId,
            'row_number' => $rowNumber,
            'student_number' => $studentNumber,
            'normalized' => $normalized,
            'action' => $diff ? ImportRowAction::Update->value : ImportRowAction::Unchanged->value,
            'errors' => [],
            'applied' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * @param  array<string, mixed>  $normalized
     * @return array<string, mixed>
     */
    private function invalidRow(int $rowNumber, string $studentNumber, array $normalized, string $field, string $message): array
    {
        return [
            'import_id' => $this->importId,
            'row_number' => $rowNumber,
            'student_number' => $studentNumber,
            'normalized' => $normalized,
            'action' => ImportRowAction::Invalid->value,
            'errors' => [['field' => $field, 'message' => $message]],
            'applied' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $chunk
     */
    private function insertChunk(array $chunk): void
    {
        foreach ($chunk as $item) {
            EnrollmentImportRow::query()->create($item);
        }
    }
}
