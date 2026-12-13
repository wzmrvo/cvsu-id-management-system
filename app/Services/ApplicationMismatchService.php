<?php

namespace App\Services;

use App\Models\Application;
use App\Models\EnrollmentRecord;
use Illuminate\Support\Str;

class ApplicationMismatchService
{
    /**
     * Compare submitted application data against the official enrollment record.
     *
     * @return array<string, array{submitted: string, record: string}>
     */
    public function detectMismatches(Application $application, ?EnrollmentRecord $record = null): array
    {
        $record ??= $application->enrollmentRecord;
        if ($record === null) {
            return ['enrollment_record' => ['submitted' => $application->student_number, 'record' => 'Not found']];
        }

        $fields = [
            'last_name' => [$application->last_name, $record->last_name],
            'first_name' => [$application->first_name, $record->first_name],
            'middle_name' => [$application->middle_name ?? '', $record->middle_name ?? ''],
            'program' => [$application->program, $record->program],
            'sex' => [$application->sex, $record->sex ?? ''],
        ];

        $mismatches = [];
        foreach ($fields as $field => [$submitted, $official]) {
            if ($official === '') {
                continue;
            }
            if ($this->normalize($submitted) !== $this->normalize($official)) {
                $mismatches[$field] = [
                    'submitted' => (string) $submitted,
                    'record' => (string) $official,
                ];
            }
        }

        return $mismatches;
    }

    private function normalize(string $value): string
    {
        $ascii = Str::ascii($value);
        $squished = preg_replace('/\s+/', ' ', trim($ascii)) ?? trim($ascii);

        return mb_strtolower($squished);
    }
}
