<?php

namespace Database\Factories;

use App\Enums\ReviewDecision;
use App\Models\Application;
use App\Models\User;
use App\Models\VerificationReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VerificationReview>
 */
class VerificationReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'reviewer_id' => User::factory()->registrar(),
            'round' => 1,
            'decision' => ReviewDecision::Approved,
            'remarks' => 'Verified against demo record.',
            'checklist' => ['photo' => true, 'signature' => true, 'info' => true],
            'decided_at' => now(),
        ];
    }
}
