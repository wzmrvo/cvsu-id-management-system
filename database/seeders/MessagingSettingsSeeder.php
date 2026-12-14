<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class MessagingSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'messaging.enabled' => ['value' => true],
            'messaging.student_daily_limit' => ['value' => 5],
            'messaging.student_thread_limit_open' => ['value' => 3],
            'messaging.max_body_chars' => ['value' => 2000],
            'messaging.announcement_confirm_threshold' => ['value' => 50],
            'messaging.subject_in_email' => ['value' => false],
            'messaging.allow_external_links' => ['value' => false],
            'mail.allowed_domains' => ['value' => 'cvsu.edu.ph'],
            'messaging.inbound_enabled' => ['value' => false],
            'messaging.retention_days' => ['value' => '[TO BE CONFIRMED BY THE UNIVERSITY]'],
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
