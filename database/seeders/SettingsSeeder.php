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
            'academic.current_year' => ['value' => '2026-2027'],
            'academic.current_semester' => ['value' => '1st'],
            'academic.previous_year' => ['value' => null],
            'academic.previous_semester' => ['value' => null],
            'academic.undo_window_hours' => ['value' => 24, 'note' => 'PLACEHOLDER'],
            'records.stale_after_days' => ['value' => 30, 'note' => 'PLACEHOLDER'],
            'records.max_rows' => ['value' => 20000],
            'records.max_file_mb' => ['value' => 10],
            'records.import_file_retention_days' => ['value' => 'PLACEHOLDER'],
            'records.sync_missing_block_percent' => ['value' => 30, 'note' => 'PLACEHOLDER'],
            'enrollment.student_number_patterns' => [
                ['label' => '9-digit 4-digit year prefix (e.g. 202400059)', 'regex' => '^20\\d{2}\\d{5}$', 'placeholder' => true, 'active' => true],
                ['label' => '9-digit 2-digit prefix (e.g. 26xxxxxxx)', 'regex' => '^\\d{2}\\d{7}$', 'placeholder' => true, 'active' => true],
            ],
            'eligibility.allow_unenrolled_applications' => ['enabled' => false],
            'eligibility.use_duration_hint' => ['enabled' => false],
            'printing.max_reprints_per_student' => ['value' => 1, 'note' => 'PLACEHOLDER'],
            'printing.require_eligibility_checklist' => ['enabled' => true],
            'legal.declaration_text' => ['value' => 'I confirm that all information I entered is true, complete, and matches my official Cavite State University records, and I understand that inaccurate declarations may delay or invalidate ID issuance under University Registrar guidelines.'],
            'trash.hold_days' => ['value' => 30, 'note' => 'PLACEHOLDER'],
            'trash.hold_days_activity_log' => ['value' => 7, 'note' => 'PLACEHOLDER'],
            'trash.auto_purge_enabled' => ['enabled' => false],
            'retention_floor_days' => [
                'accounts' => 90,
                'applications' => 90,
                'photos_files' => 30,
                'student_records' => 90,
                'messages' => 30,
                'notifications' => 30,
                'requests' => 365,
                'activity_log' => 30,
                'note' => 'PLACEHOLDER pending university retention policy',
            ],
            'data.max_batch_items' => ['value' => 20000],
            'data.password_fresh_minutes' => ['value' => 5],
            'data.cooldown_seconds' => ['value' => 10],
            'data.token_ttl_minutes' => ['value' => 10],
            'data.db_limit_mb' => ['value' => 512],
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }
    }
}
