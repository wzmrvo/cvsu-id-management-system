<?php

namespace App\Services;

use App\Models\EnrollmentRecord;

class EnrollmentLookupService
{
    /**
     * Find an official enrollment record by student number and return safe prefill data.
     *
     * @return array<string, mixed>|null
     */
    public function findByStudentNumber(string $studentNumber): ?array
    {
        $normalized = trim($studentNumber);
        if ($normalized === '') {
            return null;
        }

        $record = EnrollmentRecord::query()
            ->where('student_number', $normalized)
            ->first();

        if ($record === null) {
            return null;
        }

        return [
            'id' => $record->id,
            'student_number' => $record->student_number,
            'last_name' => $record->last_name,
            'first_name' => $record->first_name,
            'middle_name' => $record->middle_name ?? '',
            'program' => $record->program,
            'year_level' => $record->year_level ?? '',
            'sex' => $record->sex ?? '',
            'blood_type' => $record->blood_type ?? '',
            'guardian_name' => $record->guardian_name ?? '',
            'guardian_contact' => $record->guardian_contact ?? '',
        ];
    }
}
