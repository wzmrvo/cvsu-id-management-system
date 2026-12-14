<?php

namespace Tests\Feature;

use App\Enums\AcademicStatus;
use App\Enums\ApplicationStatus;
use App\Enums\ClaimScheduleStatus;
use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Enums\PrintJobStatus;
use App\Enums\ReviewDecision;
use App\Enums\SecondVerificationStatus;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\CardTemplate;
use App\Models\Claim;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\EnrollmentRecord;
use App\Models\PrintJob;
use App\Models\StudentAccountSetting;
use App\Models\User;
use App\Services\EligibilityService;
use App\Services\Printing\PrintJobService;
use App\Services\VerificationService;
use Database\Seeders\CardTemplateSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EligibilityAndPrintGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_graduated_student_is_blocked_at_eligibility_review_and_print_checkpoints(): void
    {
        $registrar = User::factory()->registrar()->create();
        $student = User::factory()->create(['student_number' => '202099088']);

        EnrollmentRecord::factory()->create([
            'student_number' => '202099088',
            'first_name' => 'Grad',
            'last_name' => 'Student',
            'program' => 'BS Information Technology',
        ]);

        StudentAccountSetting::query()->create([
            'student_number' => '202099088',
            'user_id' => $student->id,
            'academic_status' => AcademicStatus::Graduated,
        ]);

        $application = Application::factory()->create([
            'user_id' => $student->id,
            'student_number' => '202099088',
            'first_name' => 'Grad',
            'last_name' => 'Student',
            'program' => 'BS Information Technology',
            'status' => ApplicationStatus::Submitted,
        ]);

        $eligibility = app(EligibilityService::class)->check('202099088', $application);
        $this->assertSame('blocked', $eligibility['status']);

        // Review approval blocked without override
        try {
            app(VerificationService::class)->decide($application, $registrar, ReviewDecision::Approved);
            $this->fail('Expected graduated student approval to be blocked.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('ineligible', strtolower($e->getMessage()));
        }

        $slot = ClaimingSlot::factory()->create();
        $schedule = ClaimSchedule::query()->create([
            'application_id' => $application->id,
            'claiming_slot_id' => $slot->id,
            'reference_no' => 'CVSU-TEST-001',
            'status' => ClaimScheduleStatus::Scheduled,
        ]);

        $this->seed(CardTemplateSeeder::class);

        $sigDoc = ApplicationDocument::query()->create([
            'application_id' => $application->id,
            'type' => DocumentType::Signature,
            'state' => DocumentState::Active,
            'disk' => 'local',
            'path' => 'test/sig.png',
            'original_name' => 'sig.png',
            'mime' => 'image/png',
            'size_bytes' => 100,
            'sha256' => hash('sha256', 'sig'),
            'uploaded_by' => $registrar->id,
        ]);

        // Print blocked without checklist / override, and zero PrintJob created
        $application->update(['status' => ApplicationStatus::Scheduled]);
        Claim::query()->create([
            'application_id' => $application->id,
            'claim_schedule_id' => $schedule->id,
            'verified_by' => $registrar->id,
            'verified_at' => now(),
            'second_verification' => SecondVerificationStatus::PhotoValid,
            'info_check_passed' => true,
            'signature_document_id' => $sigDoc->id,
        ]);

        try {
            app(PrintJobService::class)->createJob($application->fresh(), $registrar);
            $this->fail('Expected print job creation to be blocked.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('blocked', strtolower($e->getMessage()));
        }

        $this->assertSame(0, PrintJob::query()->where('application_id', $application->id)->count());

        // Checklist missing blocks printing too
        StudentAccountSetting::query()->where('student_number', '202099088')->update(['academic_status' => AcademicStatus::Enrolled]);
        try {
            app(PrintJobService::class)->createJob($application->fresh(), $registrar, eligibilityChecklistConfirmed: false);
            $this->fail('Expected missing checklist to block printing.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('checklist', strtolower($e->getMessage()));
        }
    }

    public function test_record_changed_after_submission_triggers_warn_flag_and_reprint_limit_blocks(): void
    {
        $student = User::factory()->create(['student_number' => '202499077']);
        EnrollmentRecord::factory()->create([
            'student_number' => '202499077',
            'first_name' => 'Updated',
            'last_name' => 'Name',
            'program' => 'BS Computer Science',
        ]);

        $application = Application::factory()->create([
            'user_id' => $student->id,
            'student_number' => '202499077',
            'first_name' => 'Original',
            'last_name' => 'Name',
            'program' => 'BS Information Technology',
        ]);

        $check = app(EligibilityService::class)->check('202499077', $application);
        $this->assertSame('warn', $check['status']);
        $this->assertStringContainsString('changed since this application was submitted', implode(' ', $check['reasons']));

        $this->seed(CardTemplateSeeder::class);
        $template = CardTemplate::query()->firstOrFail();

        PrintJob::query()->create([
            'application_id' => $application->id,
            'card_template_id' => $template->id,
            'template_version' => $template->version,
            'requested_by' => $student->id,
            'driver' => 'browser',
            'printer_name' => 'HID FARGO HDP6600',
            'status' => PrintJobStatus::Printed,
        ]);
        PrintJob::query()->create([
            'application_id' => $application->id,
            'card_template_id' => $template->id,
            'template_version' => $template->version,
            'requested_by' => $student->id,
            'driver' => 'browser',
            'printer_name' => 'HID FARGO HDP6600',
            'status' => PrintJobStatus::Printed,
        ]);

        $reprintCheck = app(EligibilityService::class)->check('202499077', $application);
        $this->assertSame('blocked', $reprintCheck['status']);
    }
}
