<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Enums\ApplicationType;
use App\Models\Application;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'user_id' => User::factory(),
            'student_number' => 'DEMO-'.fake()->numerify('######'),
            'type' => ApplicationType::New,
            'status' => ApplicationStatus::Draft,
            'submitted_at' => null,
            'correction_round' => 0,
            'last_name' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'middle_name' => strtoupper(fake()->randomLetter()).'.',
            'program' => 'Bachelor of Science in Information Technology',
            'year_level' => '3rd year',
            'sex' => fake()->randomElement(['Male', 'Female']),
            'blood_type' => fake()->randomElement(['A+', 'B+', 'O+', 'AB+']),
            'province' => 'Cavite',
            'city_municipality' => 'Indang',
            'barangay' => 'Bancod',
            'street_address' => '100 Demo Road',
            'guardian_name' => fake()->name(),
            'guardian_contact' => '0917-000-'.fake()->numerify('####'),
        ];
    }
}
