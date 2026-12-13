<?php

namespace Database\Factories;

use App\Models\CardTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CardTemplate>
 */
class CardTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'CvSU Student ID (id-card-preview baseline)',
            'version' => 1,
            'is_active' => true,
            'official_confirmed' => false,
            'width_mm' => 53.98,
            'height_mm' => 85.60,
            'dpi' => 600,
            'layout' => [
                'orientation' => 'portrait',
                'logo' => 'public/images/cvsu-logo.png',
                'front' => ['student_name', 'program', 'student_number', 'photo', 'signature'],
                'back' => ['guardian_name', 'guardian_contact', 'address', 'sex', 'blood_type', 'signatory'],
            ],
        ];
    }
}
