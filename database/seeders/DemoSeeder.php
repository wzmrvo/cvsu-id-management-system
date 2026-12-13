<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\ApplicationType;
use App\Enums\ApprovalStatus;
use App\Enums\ClaimScheduleStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\EnrollmentImport;
use App\Models\EnrollmentRecord;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoSeeder extends Seeder
{
    /**
     * Seed clearly fake demo records for local and testing environments only.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('DemoSeeder cannot run outside local or testing environments.');
        }

        $registrar = User::query()->updateOrCreate(
            ['email' => 'registrar.demo@example.test'],
            [
                'name' => 'Demo Registrar Staff',
                'password' => Hash::make('LocalDemoPass!2026'),
                'email_verified_at' => now(),
                'role' => UserRole::Registrar,
                'approval_status' => ApprovalStatus::Approved,
                'employee_id' => 'DEMO-EMP-001',
                'is_active' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'pending.staff@example.test'],
            [
                'name' => 'Demo Pending Staff',
                'password' => Hash::make('LocalDemoPass!2026'),
                'email_verified_at' => now(),
                'role' => UserRole::Registrar,
                'approval_status' => ApprovalStatus::Pending,
                'employee_id' => 'DEMO-EMP-002',
                'is_active' => false,
            ],
        );

        $import = EnrollmentImport::query()->updateOrCreate(
            ['filename' => 'demo_seed_records.csv'],
            [
                'status' => 'completed',
                'dry_run' => false,
                'rows_total' => 2,
                'rows_ok' => 2,
                'rows_failed' => 0,
                'errors' => [],
                'imported_by' => $registrar->id,
            ],
        );

        $demoStudents = [
            ['DEMO-2026-001', 'Santos', 'Demo Student', 'A.', 'Female', 'Bachelor of Science in Information Technology', ApplicationStatus::Submitted, ApplicationType::New],
            ['DEMO-2026-002', 'Reyes', 'Demo Lost', 'B.', 'Male', 'Bachelor of Science in Computer Science', ApplicationStatus::Approved, ApplicationType::Replacement],
        ];

        $firstSlot = null;
        for ($i = 2; $i <= 14; $i++) {
            $date = now()->addDays($i);
            if ($date->isWeekend()) {
                continue;
            }
            $am = ClaimingSlot::query()->updateOrCreate(
                ['slot_date' => $date->toDateString(), 'starts_at' => '08:00:00', 'ends_at' => '12:00:00'],
                ['label' => 'AM', 'capacity' => 60, 'is_open' => true, 'created_by' => $registrar->id],
            );
            ClaimingSlot::query()->updateOrCreate(
                ['slot_date' => $date->toDateString(), 'starts_at' => '13:00:00', 'ends_at' => '17:00:00'],
                ['label' => 'PM', 'capacity' => 60, 'is_open' => true, 'created_by' => $registrar->id],
            );
            $firstSlot ??= $am;
        }

        foreach ($demoStudents as [$sn, $last, $first, $mid, $sex, $program, $status, $type]) {
            $email = strtolower($sn).'@example.test';
            $user = User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => "{$first} {$mid} {$last}",
                    'password' => Hash::make('LocalDemoPass!2026'),
                    'email_verified_at' => now(),
                    'role' => UserRole::Student,
                    'approval_status' => ApprovalStatus::Approved,
                    'student_number' => $sn,
                    'is_active' => true,
                ],
            );

            $record = EnrollmentRecord::query()->updateOrCreate(
                ['student_number' => $sn],
                [
                    'last_name' => $last,
                    'first_name' => $first,
                    'middle_name' => $mid,
                    'sex' => $sex,
                    'program' => $program,
                    'year_level' => '3rd year',
                    'email' => $email,
                    'academic_year' => '2026-2027',
                    'semester' => '1st Semester',
                    'blood_type' => 'O+',
                    'address' => '100 Demo St., Bancod, Indang, Cavite',
                    'guardian_name' => 'Demo Guardian',
                    'guardian_contact' => '0917-000-0000',
                    'import_id' => $import->id,
                    'source_hash' => hash('sha256', $sn),
                ],
            );

            $app = Application::query()->updateOrCreate(
                ['student_number' => $sn],
                [
                    'user_id' => $user->id,
                    'type' => $type,
                    'status' => $status,
                    'submitted_at' => now(),
                    'enrollment_record_id' => $record->id,
                    'cashier_or_number' => $type === ApplicationType::Replacement ? 'OR-DEMO-001' : null,
                    'last_name' => $last,
                    'first_name' => $first,
                    'middle_name' => $mid,
                    'program' => $program,
                    'year_level' => '3rd year',
                    'sex' => $sex,
                    'blood_type' => 'O+',
                    'province' => 'Cavite',
                    'city_municipality' => 'Indang',
                    'barangay' => 'Bancod',
                    'street_address' => '100 Demo St.',
                    'guardian_name' => 'Demo Guardian',
                    'guardian_contact' => '0917-000-0000',
                ],
            );

            if ($firstSlot && ! $app->activeSchedule()->exists()) {
                ClaimSchedule::query()->create([
                    'application_id' => $app->id,
                    'claiming_slot_id' => $firstSlot->id,
                    'status' => $status === ApplicationStatus::Approved ? ClaimScheduleStatus::Scheduled : ClaimScheduleStatus::ProvisionalHold,
                    'reference_no' => $status === ApplicationStatus::Approved ? 'CVSU-261213-001' : null,
                    'active_key' => $app->id,
                    'held_at' => now(),
                    'issued_at' => $status === ApplicationStatus::Approved ? now() : null,
                ]);
            }
        }
    }
}
