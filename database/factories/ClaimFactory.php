<?php

namespace Database\Factories;

use App\Enums\SecondVerificationStatus;
use App\Models\Application;
use App\Models\Claim;
use App\Models\ClaimSchedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Claim>
 */
class ClaimFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'claim_schedule_id' => ClaimSchedule::factory(),
            'second_verification' => SecondVerificationStatus::PhotoValid,
            'info_check_passed' => true,
            'verified_by' => User::factory()->registrar(),
            'verified_at' => now(),
            'signature_attempts' => 1,
        ];
    }
}
