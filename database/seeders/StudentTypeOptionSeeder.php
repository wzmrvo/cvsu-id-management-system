<?php

namespace Database\Seeders;

use App\Models\EnrollmentRecord;
use App\Models\ProgramDuration;
use App\Models\StudentTypeOption;
use Illuminate\Database\Seeder;

class StudentTypeOptionSeeder extends Seeder
{
    public function run(): void
    {
        $options = [
            ['group' => 'student_type', 'code' => 'new_freshman', 'label' => 'New student (first-time freshman)', 'sort_order' => 1, 'graduation_rule' => 'auto'],
            ['group' => 'student_type', 'code' => 'regular', 'label' => 'Regular', 'sort_order' => 2, 'graduation_rule' => 'auto'],
            ['group' => 'student_type', 'code' => 'irregular', 'label' => 'Irregular', 'sort_order' => 3, 'graduation_rule' => 'tbd'],
            ['group' => 'irregular_reason', 'code' => 'shiftee', 'label' => 'Shiftee', 'sort_order' => 1, 'graduation_rule' => 'none'],
            ['group' => 'irregular_reason', 'code' => 'transferee', 'label' => 'Transferee', 'sort_order' => 2, 'graduation_rule' => 'none'],
            ['group' => 'irregular_reason', 'code' => 'returning_after_stop', 'label' => 'Returning after a stop', 'sort_order' => 3, 'graduation_rule' => 'none'],
            ['group' => 'irregular_reason', 'code' => 'not_sure', 'label' => 'Not sure', 'sort_order' => 4, 'graduation_rule' => 'none'],
        ];

        foreach ($options as $option) {
            StudentTypeOption::query()->firstOrCreate(
                ['group' => $option['group'], 'code' => $option['code']],
                [
                    'label' => $option['label'],
                    'is_active' => true,
                    'sort_order' => $option['sort_order'],
                    'graduation_rule' => $option['graduation_rule'],
                ],
            );
        }

        EnrollmentRecord::query()
            ->select('program')
            ->distinct()
            ->pluck('program')
            ->filter()
            ->each(function (string $program): void {
                ProgramDuration::query()->firstOrCreate(
                    ['program' => $program],
                    ['years' => null, 'is_confirmed' => false],
                );
            });
    }
}
