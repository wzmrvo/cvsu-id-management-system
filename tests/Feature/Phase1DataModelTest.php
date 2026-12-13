<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\CardTemplate;
use App\Models\Claim;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\EnrollmentRecord;
use App\Models\PrintJob;
use App\Models\User;
use App\Models\VerificationReview;
use App\Services\ActivityLogger;
use App\Services\ApplicationStateMachine;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class Phase1DataModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_and_relationships_work(): void
    {
        $student = User::factory()->create();
        $registrar = User::factory()->registrar()->create();
        $enrollment = EnrollmentRecord::factory()->create(['student_number' => $student->student_number]);
        $application = Application::factory()->create([
            'user_id' => $student->id,
            'student_number' => $student->student_number,
            'enrollment_record_id' => $enrollment->id,
        ]);
        $document = ApplicationDocument::factory()->create([
            'application_id' => $application->id,
            'uploaded_by' => $student->id,
        ]);
        $review = VerificationReview::factory()->create([
            'application_id' => $application->id,
            'reviewer_id' => $registrar->id,
        ]);
        $slot = ClaimingSlot::factory()->create();
        $schedule = ClaimSchedule::factory()->create([
            'application_id' => $application->id,
            'claiming_slot_id' => $slot->id,
            'active_key' => $application->id,
        ]);
        $template = CardTemplate::factory()->create(['created_by' => $registrar->id]);
        $printJob = PrintJob::factory()->create([
            'application_id' => $application->id,
            'card_template_id' => $template->id,
            'requested_by' => $registrar->id,
        ]);
        $claim = Claim::factory()->create([
            'application_id' => $application->id,
            'claim_schedule_id' => $schedule->id,
            'verified_by' => $registrar->id,
            'face_document_id' => $document->id,
            'print_job_id' => $printJob->id,
        ]);

        $this->assertTrue($student->isStudent());
        $this->assertTrue($registrar->isRegistrar());
        $this->assertSame(UserRole::Registrar, $registrar->role);
        $this->assertSame($student->id, $application->user->id);
        $this->assertSame($enrollment->id, $application->enrollmentRecord->id);
        $this->assertCount(1, $application->documents);
        $this->assertSame($review->id, $application->reviews->first()->id);
        $this->assertSame($schedule->id, $application->activeSchedule->id);
        $this->assertSame($claim->id, $application->claim->id);
        $this->assertFalse($template->official_confirmed);
    }

    public function test_sensitive_fields_are_encrypted_at_rest(): void
    {
        $application = Application::factory()->create([
            'street_address' => 'Blk 4 Lot 12 Greenville Homes',
            'guardian_name' => 'Dana Sample',
            'guardian_contact' => '0908-000-1234',
        ]);

        $raw = DB::table('applications')->where('id', $application->id)->first();

        $this->assertNotSame('Blk 4 Lot 12 Greenville Homes', $raw->street_address);
        $this->assertNotSame('Dana Sample', $raw->guardian_name);
        $this->assertNotSame('0908-000-1234', $raw->guardian_contact);
        $this->assertSame('Blk 4 Lot 12 Greenville Homes', $application->fresh()->street_address);
    }

    public function test_activity_logs_are_append_only_and_hash_chained(): void
    {
        $actor = User::factory()->admin()->create();
        $logger = app(ActivityLogger::class);

        $first = $logger->log('test.first', $actor, null, ['step' => 1]);
        $second = $logger->log('test.second', $actor, null, ['step' => 2]);

        $this->assertSame($first->hash, $second->prev_hash);
        $this->assertTrue($logger->verifyChain());

        $this->expectException(LogicException::class);
        $first->update(['action' => 'tampered']);
    }

    public function test_activity_log_cannot_be_deleted(): void
    {
        $logger = app(ActivityLogger::class);
        $log = $logger->log('test.delete_check');

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_state_machine_enforces_transitions_and_logs_history(): void
    {
        $student = User::factory()->create();
        $registrar = User::factory()->registrar()->create();
        $application = Application::factory()->create([
            'user_id' => $student->id,
            'status' => ApplicationStatus::Draft,
        ]);

        $machine = app(ApplicationStateMachine::class);

        $submitted = $machine->transition($application, ApplicationStatus::Submitted, $student);
        $this->assertSame(ApplicationStatus::Submitted, $submitted->status);
        $this->assertNotNull($submitted->submitted_at);

        $approved = $machine->transition($submitted, ApplicationStatus::Approved, $registrar);
        $this->assertSame(ApplicationStatus::Approved, $approved->status);

        $this->assertSame(2, ActivityLog::query()->count());

        $this->expectException(DomainException::class);
        $machine->transition($approved, ApplicationStatus::Draft, $registrar);
    }
}
