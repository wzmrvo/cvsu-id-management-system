<?php

namespace App\Services;

use App\Models\EnrollmentImport;
use App\Models\EnrollmentRecord;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CsvEnrollmentImportService
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function import(UploadedFile $file, User $actor, bool $dryRun = false): EnrollmentImport
    {
        $handle = fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            return EnrollmentImport::query()->create([
                'filename' => basename($file->getClientOriginalName()),
                'status' => 'failed',
                'dry_run' => $dryRun,
                'rows_total' => 0,
                'rows_ok' => 0,
                'rows_failed' => 0,
                'errors' => ['Unable to open CSV file.'],
                'imported_by' => $actor->id,
            ]);
        }

        $headerRow = fgetcsv($handle);
        if ($headerRow === false) {
            fclose($handle);

            return EnrollmentImport::query()->create([
                'filename' => basename($file->getClientOriginalName()),
                'status' => 'failed',
                'dry_run' => $dryRun,
                'rows_total' => 0,
                'rows_ok' => 0,
                'rows_failed' => 0,
                'errors' => ['CSV file is empty.'],
                'imported_by' => $actor->id,
            ]);
        }

        $headers = array_map(
            fn (?string $h): string => preg_replace('/[^a-z0-9_]/', '_', strtolower(trim((string) $h))) ?? '',
            $headerRow,
        );

        $rowsTotal = 0;
        $rowsOk = 0;
        $rowsFailed = 0;
        $errors = [];

        $import = EnrollmentImport::query()->create([
            'filename' => basename($file->getClientOriginalName()),
            'status' => 'processing',
            'dry_run' => $dryRun,
            'imported_by' => $actor->id,
        ]);

        DB::transaction(function () use ($handle, $headers, $import, $dryRun, &$rowsTotal, &$rowsOk, &$rowsFailed, &$errors): void {
            while (($cols = fgetcsv($handle)) !== false) {
                if ($cols === [null] || $cols === []) {
                    continue;
                }

                $rowsTotal++;
                $row = [];
                foreach ($headers as $idx => $key) {
                    $row[$key] = trim((string) ($cols[$idx] ?? ''));
                }

                $studentNumber = $row['student_number'] ?? $row['student_no'] ?? $row['id_number'] ?? '';
                $lastName = $row['last_name'] ?? $row['surname'] ?? '';
                $firstName = $row['first_name'] ?? $row['given_name'] ?? '';
                $program = $row['program'] ?? $row['course'] ?? '';

                if ($studentNumber === '' || $lastName === '' || $firstName === '' || $program === '') {
                    $rowsFailed++;
                    $errors[] = "Row {$rowsTotal}: missing required student_number, last_name, first_name, or program.";

                    continue;
                }

                if (! $dryRun) {
                    $payload = [
                        'last_name' => $lastName,
                        'first_name' => $firstName,
                        'middle_name' => $row['middle_name'] ?? $row['mi'] ?? null,
                        'sex' => ($row['sex'] ?? '') !== '' ? $row['sex'] : null,
                        'program' => $program,
                        'year_level' => ($row['year_level'] ?? '') !== '' ? $row['year_level'] : null,
                        'email' => ($row['email'] ?? '') !== '' ? $row['email'] : null,
                        'blood_type' => ($row['blood_type'] ?? '') !== '' ? $row['blood_type'] : null,
                        'guardian_name' => ($row['guardian_name'] ?? '') !== '' ? $row['guardian_name'] : null,
                        'guardian_contact' => ($row['guardian_contact'] ?? '') !== '' ? $row['guardian_contact'] : null,
                        'import_id' => $import->id,
                        'source_hash' => hash('sha256', implode('|', $row)),
                    ];

                    EnrollmentRecord::query()->updateOrCreate(
                        ['student_number' => $studentNumber],
                        $payload,
                    );
                }

                $rowsOk++;
            }
        });

        fclose($handle);

        $import->update([
            'status' => $rowsFailed > 0 && $rowsOk === 0 ? 'failed' : 'completed',
            'rows_total' => $rowsTotal,
            'rows_ok' => $rowsOk,
            'rows_failed' => $rowsFailed,
            'errors' => $errors,
        ]);

        $this->activityLogger->log('enrollment.csv_imported', $actor, $import, [
            'dry_run' => $dryRun,
            'rows_total' => $rowsTotal,
            'rows_ok' => $rowsOk,
            'rows_failed' => $rowsFailed,
        ]);

        return $import;
    }
}
