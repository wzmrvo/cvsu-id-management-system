<?php

namespace Database\Factories;

use App\Models\EnrollmentImport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnrollmentImport>
 */
class EnrollmentImportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'filename' => 'demo_enrollment_'.fake()->numerify('###').'.csv',
            'status' => 'completed',
            'dry_run' => false,
            'rows_total' => 10,
            'rows_ok' => 10,
            'rows_failed' => 0,
            'errors' => [],
            'imported_by' => User::factory()->registrar(),
        ];
    }
}
