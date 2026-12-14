<?php

namespace Tests\Feature;

use App\Enums\AcademicStatus;
use App\Enums\ImportOperation;
use App\Enums\ImportRowAction;
use App\Models\EnrollmentImport;
use App\Models\EnrollmentImportRow;
use App\Models\EnrollmentRecord;
use App\Models\ProgramDuration;
use App\Models\Setting;
use App\Models\StudentAccountSetting;
use App\Models\StudentTypeOption;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\StudentTypeOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RecordsPhase1Test extends TestCase
{
    use RefreshDatabase;

    public function test_student_type_options_and_settings_seed_idempotently(): void
    {
        EnrollmentRecord::factory()->create(['program' => 'BS Information Technology']);

        $this->seed(StudentTypeOptionSeeder::class);
        $this->seed(StudentTypeOptionSeeder::class);
        $this->seed(SettingsSeeder::class);

        $this->assertSame(3, StudentTypeOption::query()->where('group', 'student_type')->count());
        $this->assertSame(4, StudentTypeOption::query()->where('group', 'irregular_reason')->count());
        $this->assertDatabaseHas('program_durations', [
            'program' => 'BS Information Technology',
            'years' => null,
            'is_confirmed' => false,
        ]);
        $this->assertSame('2026-2027', Setting::getValue('academic.current_year')['value']);
        $this->assertCount(2, Setting::getValue('enrollment.student_number_patterns'));
    }

    public function test_sensitive_columns_in_new_tables_are_encrypted_at_rest(): void
    {
        $user = User::factory()->create();
        $setting = StudentAccountSetting::query()->create([
            'student_number' => '202499001',
            'user_id' => $user->id,
            'academic_status' => AcademicStatus::Enrolled,
            'staff_notes' => 'CONFIDENTIAL_STAFF_NOTE_XYZ',
        ]);

        $rawSetting = DB::table('student_account_settings')->where('id', $setting->id)->first();
        $this->assertNotSame('CONFIDENTIAL_STAFF_NOTE_XYZ', $rawSetting->staff_notes);
        $this->assertSame('CONFIDENTIAL_STAFF_NOTE_XYZ', $setting->fresh()->staff_notes);

        $import = EnrollmentImport::query()->create([
            'filename' => 'sample.csv',
            'operation' => ImportOperation::AddNew,
            'imported_by' => $user->id,
        ]);

        $row = EnrollmentImportRow::query()->create([
            'import_id' => $import->id,
            'row_number' => 2,
            'student_number' => '202499001',
            'normalized' => ['guardian_contact' => '09171234567'],
            'action' => ImportRowAction::Create,
        ]);

        $rawRow = DB::table('enrollment_import_rows')->where('id', $row->id)->first();
        $this->assertStringNotContainsString('09171234567', (string) $rawRow->normalized);
        $this->assertSame('09171234567', $row->fresh()->normalized['guardian_contact']);
    }

    public function test_phase_1_migration_rolls_back_and_remigrates_cleanly(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 1])->assertExitCode(0);
        $this->artisan('migrate')->assertExitCode(0);

        $this->assertTrue(ProgramDuration::query()->count() >= 0);
    }
}
