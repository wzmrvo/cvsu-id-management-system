<?php

namespace Database\Seeders;

use App\Models\CardTemplate;
use Illuminate\Database\Seeder;

class CardTemplateSeeder extends Seeder
{
    /**
     * Seed v1 card template from the id-card-preview baseline.
     */
    public function run(): void
    {
        CardTemplate::query()->updateOrCreate(
            [
                'name' => 'CvSU Student ID (id-card-preview baseline)',
                'version' => 1,
            ],
            [
                'is_active' => true,
                'official_confirmed' => false,
                'width_mm' => 53.98,
                'height_mm' => 85.60,
                'dpi' => 600,
                'layout' => [
                    'orientation' => 'portrait',
                    'logo' => 'public/images/cvsu-logo.png',
                    'campus' => 'Indang, Cavite',
                    'motto' => 'TRUTH · EXCELLENCE · SERVICE',
                    'front' => ['student_name', 'program', 'student_number', 'photo', 'signature'],
                    'back' => ['guardian_name', 'guardian_contact', 'address', 'sex', 'blood_type', 'signatory'],
                ],
            ],
        );
    }
}
