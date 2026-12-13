<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Seed baseline system settings idempotently.
     */
    public function run(): void
    {
        $defaults = [
            'service_hours' => ['start' => '07:00', 'end' => '18:00'],
            'slot_capacity' => ['am_limit' => 60, 'pm_limit' => 60, 'daily_capacity' => 120, 'configurable' => true],
            'reschedule_limit' => ['value' => 1, 'note' => 'PLACEHOLDER pending the registrar'],
            'cor_required' => ['enabled' => false, 'note' => 'Configurable: false by default per client'],
            'claiming_location' => ['text' => "Registrar's Office · ID Processing Desk, Main Campus, Indang, Cavite"],
            'email_domain' => ['domain' => 'cvsu.edu.ph'],
            'registrar_signatory' => [
                'name' => 'EDWINA O. RODEROS, RPm',
                'title' => 'University Registrar',
                'signature_path' => null,
            ],
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }
    }
}
