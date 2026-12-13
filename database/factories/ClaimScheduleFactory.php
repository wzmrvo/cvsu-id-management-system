<?php

namespace Database\Factories;

use App\Enums\ClaimScheduleStatus;
use App\Models\Application;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClaimSchedule>
 */
class ClaimScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'claiming_slot_id' => ClaimingSlot::factory(),
            'reference_no' => null,
            'status' => ClaimScheduleStatus::ProvisionalHold,
            'attempt_no' => 1,
            'held_at' => now(),
        ];
    }
}
