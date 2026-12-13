<?php

namespace Database\Factories;

use App\Models\EnrollmentImport;
use App\Models\EnrollmentRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnrollmentRecord>
 */
class EnrollmentRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $studentNumber = 'DEMO-'.fake()->unique()->numerify('######');

        return [
            'student_number' => $studentNumber,
            'last_name' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'middle_name' => strtoupper(fake()->randomLetter()).'.',
            'sex' => fake()->randomElement(['Male', 'Female']),
            'program' => 'Bachelor of Science in Information Technology',
            'year_level' => fake()->randomElement(['1st year', '2nd year', '3rd year', '4th year']),
            'section' => 'BSIT-3A',
            'email' => strtolower($studentNumber).'@example.test',
            'academic_year' => '2026-2027',
            'semester' => '1st Semester',
            'blood_type' => fake()->randomElement(['A+', 'B+', 'O+', 'AB+']),
            'address' => '123 Sample St., Poblacion, Indang, Cavite',
            'guardian_name' => fake()->name(),
            'guardian_contact' => '0917-000-'.fake()->numerify('####'),
            'import_id' => EnrollmentImport::factory(),
            'source_hash' => hash('sha256', $studentNumber),
        ];
    }
}
