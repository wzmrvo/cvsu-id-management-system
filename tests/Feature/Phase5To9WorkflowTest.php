<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStatus;
use App\Enums\ClaimScheduleStatus;
use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Enums\EnhancementStatus;
use App\Enums\PrintJobDriver;
use App\Enums\PrintJobStatus;
use App\Enums\ReviewDecision;
use App\Enums\SecondVerificationStatus;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\CardTemplate;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\EnrollmentRecord;
use App\Models\PrintAgent;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ApplicationMismatchService;
use App\Services\BookingService;
use App\Services\ClaimingService;
use App\Services\ClaimingSlipPdfService;
use App\Services\EnhancementPolicy;
use App\Services\GdPhotoEnhancer;
use App\Services\GeminiPhotoEnhancer;
use App\Services\Printing\CardRenderer;
use App\Services\Printing\FakePrintDriver;
use App\Services\Printing\PrintDriver;
use App\Services\Printing\PrintJobService;
use App\Services\QrCodeService;
use App\Services\VerificationService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase5To9WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makePngFile(): UploadedFile
    {
        $img = imagecreatetruecolor(400, 400);
        $white = imagecolorallocate($img, 255, 255, 255);
        imagefill($img, 0, 0, $white);
        $tmp = tempnam(sys_get_temp_dir(), 'enh').'.png';
        imagepng($img, $tmp);
        imagedestroy($img);

        return new UploadedFile($tmp, 'photo.png', 'image/png', null, true);
    }

    public function test_csv_import_and_mismatch_normalization(): void
    {
        $registrar = User::factory()->registrar()->create();

        $csvContent = "student_number,last_name,first_name,middle_name,program,sex\nDEMO-9001,Peliña,Loraine,R.,Bachelor of Science in Information Technology,Female\n";
        $csvFile = UploadedFile::fake()->createWithContent('records.csv', $csvContent);

        $this->actingAs($registrar)->post('/registrar/records/import-csv', [
            'csv' => $csvFile,
        ])->assertRedirect();

        $record = EnrollmentRecord::query()->where('student_number', 'DEMO-9001')->firstOrFail();
        $this->assertSame('Peliña', $record->last_name);

        $app = Application::factory()->create([
            'student_number' => 'DEMO-9001',
            'enrollment_record_id' => $record->id,
            'last_name' => '  pelina ',
            'first_name' => 'LORAINE',
            'middle_name' => 'R.',
            'program' => 'Bachelor of Science in Information Technology',
            'sex' => 'Female',
        ]);

        $mismatches = app(ApplicationMismatchService::class)->detectMismatches($app, $record);
        $this->assertSame([], $mismatches);
    }

    public function test_enhancement_policy_rejects_identity_changes_and_preserves_original(): void
    {
        Storage::fake('local');

        $policy = new EnhancementPolicy;
        $this->assertTrue($policy->isAllowed(['brightness', 'contrast']));
        $this->assertFalse($policy->isAllowed(['brightness'], 'make face younger and add smile'));

        $registrar = User::factory()->registrar()->create();
        $app = Application::factory()->create();
        $png = $this->makePngFile();
        Storage::disk('local')->put('private/orig.png', file_get_contents($png->getRealPath()));

        $origDoc = ApplicationDocument::factory()->create([
            'application_id' => $app->id,
            'type' => DocumentType::PhotoSubmitted,
            'path' => 'private/orig.png',
            'mime' => 'image/png',
            'state' => DocumentState::Active,
        ]);

        $enhancement = app(GdPhotoEnhancer::class)->enhance($origDoc, ['brightness'], $registrar);

        $this->assertSame(EnhancementStatus::Completed, $enhancement->status);
        $this->assertNotNull($enhancement->result_document_id);
        $this->assertSame(DocumentState::Active, $origDoc->fresh()->state);
        $this->assertSame($origDoc->id, $enhancement->resultDocument->derived_from_id);
    }

    public function test_approval_promotes_provisional_hold_and_rejection_releases_it(): void
    {
        $registrar = User::factory()->registrar()->create();
        $slot = ClaimingSlot::factory()->create([
            'slot_date' => now()->addDays(4)->toDateString(),
            'capacity' => 60,
            'booked_count' => 1,
        ]);

        $appApprove = Application::factory()->create(['status' => ApplicationStatus::Submitted]);
        ClaimSchedule::factory()->create([
            'application_id' => $appApprove->id,
            'claiming_slot_id' => $slot->id,
            'status' => ClaimScheduleStatus::ProvisionalHold,
            'active_key' => $appApprove->id,
        ]);

        $verifier = app(VerificationService::class);
        $approved = $verifier->decide($appApprove, $registrar, ReviewDecision::Approved, 'OK');

        $this->assertSame(ApplicationStatus::Scheduled, $approved->status);
        $schedule = $approved->activeSchedule;
        $this->assertNotNull($schedule->reference_no);
        $this->assertStringStartsWith('CVSU-', $schedule->reference_no);

        $qrSvg = app(QrCodeService::class)->svgForReference($schedule->reference_no);
        $this->assertStringContainsString('<svg', $qrSvg);

        $pdf = app(ClaimingSlipPdfService::class)->renderBinary($schedule);
        $this->assertStringStartsWith('%PDF-', $pdf);

        // Rejection releases hold
        $appReject = Application::factory()->create(['status' => ApplicationStatus::Submitted]);
        ClaimSchedule::factory()->create([
            'application_id' => $appReject->id,
            'claiming_slot_id' => $slot->id,
            'status' => ClaimScheduleStatus::ProvisionalHold,
            'active_key' => $appReject->id,
        ]);
        $slot->increment('booked_count');

        $verifier->decide($appReject, $registrar, ReviewDecision::Rejected, 'Invalid submission');
        $this->assertSame(1, $slot->fresh()->booked_count);
    }

    public function test_reschedule_limit_and_claiming_day_to_print_and_claim(): void
    {
        Storage::fake('local');
        $this->app->bind(PrintDriver::class, FakePrintDriver::class);

        $registrar = User::factory()->registrar()->create();
        $template = CardTemplate::factory()->create(['is_active' => true]);
        $slot = ClaimingSlot::factory()->create(['slot_date' => now()->toDateString()]);
        $futureSlot = ClaimingSlot::factory()->create(['slot_date' => now()->addDays(5)->toDateString()]);

        $app = Application::factory()->create(['status' => ApplicationStatus::Scheduled]);
        $schedule = ClaimSchedule::factory()->create([
            'application_id' => $app->id,
            'claiming_slot_id' => $slot->id,
            'reference_no' => 'CVSU-261213-001',
            'status' => ClaimScheduleStatus::Scheduled,
            'active_key' => $app->id,
            'issued_at' => now(),
        ]);

        $claimingService = app(ClaimingService::class);
        $lookup = $claimingService->lookupByReference('CVSU-261213-001');
        $this->assertTrue($lookup['valid']);
        $this->assertSame('active_today', $lookup['code']);

        $claim = $claimingService->recordSecondVerification($schedule, $registrar, SecondVerificationStatus::PhotoValid, true);
        $sigData = 'data:image/png;base64,'.base64_encode(file_get_contents($this->makePngFile()->getRealPath()));
        $claim = $claimingService->captureSignature($claim, $registrar, $sigData);

        // Cannot claim before printed job
        try {
            $claimingService->markClaimed($claim, $registrar);
            $this->fail('Expected DomainException before print.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('printed', $e->getMessage());
        }

        $job = app(PrintJobService::class)->createJob($app->fresh(), $registrar, PrintJobDriver::Pdf);
        $this->assertSame(PrintJobStatus::Printed, $job->status);
        $this->assertTrue(Storage::disk('local')->exists($job->file_path));

        $claimed = $claimingService->markClaimed($claim->fresh(), $registrar);
        $this->assertNotNull($claimed->claimed_at);
        $this->assertSame(ApplicationStatus::Claimed, $app->fresh()->status);

        // Lookup after claim is invalid
        $afterLookup = $claimingService->lookupByReference('CVSU-261213-001');
        $this->assertFalse($afterLookup['valid']);
        $this->assertSame('already_claimed', $afterLookup['code']);

        // Reschedule limit check on missed application
        $missedApp = Application::factory()->create(['status' => ApplicationStatus::Missed]);
        ClaimSchedule::factory()->create([
            'application_id' => $missedApp->id,
            'claiming_slot_id' => $slot->id,
            'reference_no' => 'CVSU-261213-002',
            'status' => ClaimScheduleStatus::Missed,
            'active_key' => $missedApp->id,
        ]);
        $rescheduled = app(BookingService::class)->reschedule($missedApp, $futureSlot->id, $registrar);
        $this->assertSame(ClaimScheduleStatus::Scheduled, $rescheduled->status);
        $this->assertSame(2, $rescheduled->attempt_no);

        // CardRenderer renders valid PDF
        $rendered = app(CardRenderer::class)->renderToPrivatePdf($app->fresh(), $template);
        $this->assertStringStartsWith('%PDF-', $rendered['binary']);
    }

    public function test_print_agent_api_auth_lease_and_admin_features(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $pendingStaff = User::factory()->registrar(ApprovalStatus::Pending)->create();

        // Admin approves staff
        $this->actingAs($admin)
            ->post("/admin/users/{$pendingStaff->id}/approve-staff")
            ->assertRedirect();
        $this->assertSame(ApprovalStatus::Approved, $pendingStaff->fresh()->approval_status);
        $this->assertTrue($pendingStaff->fresh()->is_active);

        // Admin CSV export escapes formula injection
        Application::factory()->create(['student_number' => '=CMD("calc")']);
        $csvRes = $this->actingAs($admin)->get('/admin/reports/export');
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString("'=CMD", $csvContent);

        // Print Agent API auth & lease
        $plainToken = 'secret-agent-token-2026';
        PrintAgent::query()->create([
            'name' => 'Desk-01',
            'token_hash' => hash('sha256', $plainToken),
            'printer_name' => 'HID FARGO HDP6600',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $this->getJson('/api/print-agent/jobs/next')->assertUnauthorized();

        $app = Application::factory()->create(['status' => ApplicationStatus::Scheduled]);
        $template = CardTemplate::factory()->create(['is_active' => true]);
        $slot = ClaimingSlot::factory()->create();
        $sched = ClaimSchedule::factory()->create([
            'application_id' => $app->id,
            'claiming_slot_id' => $slot->id,
            'reference_no' => 'CVSU-261213-099',
            'status' => ClaimScheduleStatus::Scheduled,
            'active_key' => $app->id,
        ]);
        $claimService = app(ClaimingService::class);
        $claim = $claimService->recordSecondVerification($sched, $pendingStaff->fresh(), SecondVerificationStatus::PhotoValid, true);
        $sigData = 'data:image/png;base64,'.base64_encode(file_get_contents($this->makePngFile()->getRealPath()));
        $claimService->captureSignature($claim, $pendingStaff->fresh(), $sigData);

        $job = app(PrintJobService::class)->createJob($app, $pendingStaff->fresh(), PrintJobDriver::Agent);

        $next = $this->withToken($plainToken)->getJson('/api/print-agent/jobs/next');
        $next->assertOk()->assertJsonPath('job.id', $job->id);

        $this->withToken($plainToken)->get("/api/print-agent/jobs/{$job->id}/file")->assertOk();

        $this->withToken($plainToken)
            ->postJson("/api/print-agent/jobs/{$job->id}/result", ['status' => 'printed'])
            ->assertOk()
            ->assertJsonPath('status', 'printed');

        $this->assertTrue(app(ActivityLogger::class)->verifyChain());
    }

    public function test_calendar_can_switch_from_custom_time_back_to_standard_or_unavailable(): void
    {
        $registrar = User::factory()->registrar()->create();
        $date = now()->addDays(6)->toDateString();

        $this->actingAs($registrar)->post('/registrar/claiming-calendar/date', [
            'slot_date' => $date,
            'mode' => 'custom',
            'custom_label' => 'Half Day',
            'custom_starts_at' => '09:00',
            'custom_ends_at' => '14:00',
            'custom_capacity' => 40,
        ])->assertRedirect();

        $this->assertSame(1, ClaimingSlot::query()->where('slot_date', $date)->where('is_open', true)->count());

        $this->actingAs($registrar)->post('/registrar/claiming-calendar/date', [
            'slot_date' => $date,
            'mode' => 'all_day',
        ])->assertRedirect();

        $openLabels = ClaimingSlot::query()->where('slot_date', $date)->where('is_open', true)->pluck('label')->all();
        $this->assertEqualsCanonicalizing(['AM', 'PM'], $openLabels);

        $this->actingAs($registrar)->post('/registrar/claiming-calendar/date', [
            'slot_date' => $date,
            'mode' => 'unavailable',
            'blocked_reason' => 'CvSU Foundation Day',
        ])->assertRedirect();

        $this->assertSame(0, ClaimingSlot::query()->where('slot_date', $date)->where('is_open', true)->count());
    }

    public function test_student_can_reschedule_scheduled_appointment_anytime_and_gemini_is_disabled_by_default(): void
    {
        $student = User::factory()->create();
        $oldSlot = ClaimingSlot::factory()->create(['slot_date' => now()->addDays(4)->toDateString(), 'booked_count' => 1]);
        $newSlot = ClaimingSlot::factory()->create(['slot_date' => now()->addDays(6)->toDateString(), 'booked_count' => 0]);

        $app = Application::factory()->create([
            'user_id' => $student->id,
            'status' => ApplicationStatus::Scheduled,
        ]);
        ClaimSchedule::factory()->create([
            'application_id' => $app->id,
            'claiming_slot_id' => $oldSlot->id,
            'reference_no' => 'CVSU-261217-001',
            'status' => ClaimScheduleStatus::Scheduled,
            'active_key' => $app->id,
        ]);

        $this->actingAs($student)->post('/student/schedule/reschedule', [
            'claiming_slot_id' => $newSlot->id,
            'reason' => 'Family emergency',
        ])->assertRedirect('/student/schedule');

        $this->assertSame(0, $oldSlot->fresh()->booked_count);
        $this->assertSame(1, $newSlot->fresh()->booked_count);
        $this->assertSame(ClaimScheduleStatus::Scheduled, $app->fresh()->activeSchedule->status);

        $doc = ApplicationDocument::factory()->create(['application_id' => $app->id]);
        $this->expectException(DomainException::class);
        app(GeminiPhotoEnhancer::class)->enhance($doc, ['brightness'], $student);
    }

    public function test_auto_photo_enhance_endpoint_handles_gemini_success_and_rate_limit(): void
    {
        $student = User::factory()->create();
        config(['services.gemini.photo_enhancement_enabled' => true, 'services.gemini.key' => 'fake-key']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['error' => ['status' => 'RESOURCE_EXHAUSTED']], 429)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'inlineData' => [
                                    'mimeType' => 'image/png',
                                    'data' => base64_encode(file_get_contents($this->makePngFile()->getRealPath())),
                                ],
                            ]],
                        ],
                    ]],
                ], 200),
        ]);

        $this->actingAs($student)
            ->postJson('/student/photo-enhance', ['photo' => $this->makePngFile()])
            ->assertOk()
            ->assertJson(['ok' => true, 'limit_hit' => true]);

        $this->actingAs($student)
            ->postJson('/student/photo-enhance', ['photo' => $this->makePngFile()])
            ->assertOk()
            ->assertJson(['ok' => true, 'limit_hit' => false]);
    }

    public function test_registrar_can_replace_submitted_photo_with_finalized_1x1_photo(): void
    {
        Storage::fake('local');
        $registrar = User::factory()->registrar()->create();
        $application = Application::factory()->create();

        $this->actingAs($registrar)
            ->post("/registrar/verification/{$application->public_id}/replace-photo", [
                'photo' => $this->makePngFile(),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('application_documents', [
            'application_id' => $application->id,
            'type' => 'photo_enhanced',
            'state' => 'active',
        ]);
    }
}
