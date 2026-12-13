<?php

namespace Database\Factories;

use App\Models\ClaimingSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClaimingSlot>
 */
class ClaimingSlotFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slot_date' => now()->addDays(fake()->numberBetween(3, 21))->toDateString(),
            'starts_at' => '08:00:00',
            'ends_at' => '12:00:00',
            'label' => 'AM',
            'capacity' => 60,
            'booked_count' => 0,
            'is_open' => true,
        ];
    }
}
