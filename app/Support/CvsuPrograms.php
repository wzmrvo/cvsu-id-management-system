<?php

namespace App\Support;

use App\Models\EnrollmentRecord;
use App\Models\ProgramDuration;
use Throwable;

class CvsuPrograms
{
    /**
     * Return official CvSU programs grouped by college, appending any
     * unlisted legacy/enrolled programs found in the database.
     *
     * @return array<string, list<string>>
     */
    public static function grouped(): array
    {
        /** @var array<string, list<string>> $groups */
        $groups = config('cvsu_programs', []);

        $knownLower = [];
        foreach ($groups as $programs) {
            foreach ($programs as $program) {
                $knownLower[mb_strtolower(trim($program))] = true;
            }
        }

        $extras = [];
        try {
            $dbPrograms = EnrollmentRecord::query()
                ->select('program')
                ->whereNotNull('program')
                ->where('program', '!=', '')
                ->distinct()
                ->pluck('program')
                ->merge(
                    ProgramDuration::query()
                        ->select('program')
                        ->whereNotNull('program')
                        ->where('program', '!=', '')
                        ->distinct()
                        ->pluck('program'),
                );

            foreach ($dbPrograms as $program) {
                $trimmed = trim((string) $program);
                $lower = mb_strtolower($trimmed);
                if ($trimmed !== '' && ! isset($knownLower[$lower])) {
                    $knownLower[$lower] = true;
                    $extras[] = $trimmed;
                }
            }
        } catch (Throwable) {
            $extras = [];
        }

        if ($extras !== []) {
            sort($extras, SORT_NATURAL | SORT_FLAG_CASE);
            $groups['Other Enrolled Programs'] = $extras;
        }

        return $groups;
    }

    /**
     * Return a flat unique list of all official and enrolled CvSU program names.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        $flat = [];
        foreach (self::grouped() as $programs) {
            foreach ($programs as $program) {
                $flat[] = $program;
            }
        }

        return array_values(array_unique($flat));
    }
}
