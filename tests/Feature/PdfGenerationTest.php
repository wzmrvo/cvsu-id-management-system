<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ClaimScheduleStatus;
use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Enums\SecondVerificationStatus;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Claim;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\User;
use Database\Seeders\CardTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PdfGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_claiming_slip_pdf_and_cr80_print_pdf_generate_cleanly(): void
    {
        Storage::fake('local');
        $this->seed(CardTemplateSeeder::class);

        $student = User::factory()->create(['student_number' => '202499150']);
        $registrar = User::factory()->registrar()->create();

        $slot = ClaimingSlot::factory()->create(['slot_date' => now()->addDays(3)->toDateString()]);
        $app = Application::factory()->create([
            'user_id' => $student->id,
            'student_number' => '202499150',
            'status' => ApplicationStatus::Scheduled,
        ]);

        $schedule = ClaimSchedule::query()->create([
            'application_id' => $app->id,
            'claiming_slot_id' => $slot->id,
            'reference_no' => 'CVSU-261216-999',
            'status' => ClaimScheduleStatus::Scheduled,
            'active_key' => $app->id,
        ]);

        // 1. Student downloads claiming slip PDF
        $slipResp = $this->actingAs($student)->get("/student/schedule/{$schedule->id}/slip");
        $slipResp->assertOk();
        $slipResp->assertHeader('content-type', 'application/pdf');

        // 2. Registrar generates CR80 Print PDF
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        Storage::disk('local')->put('private/test/photo.png', $tinyPng);
        Storage::disk('local')->put('private/test/sig.png', $tinyPng);

        ApplicationDocument::query()->create([
            'application_id' => $app->id,
            'type' => DocumentType::PhotoSubmitted,
            'state' => DocumentState::Active,
            'disk' => 'local',
            'path' => 'private/test/photo.png',
            'original_name' => 'photo.png',
            'mime' => 'image/png',
            'size_bytes' => strlen($tinyPng),
            'sha256' => hash('sha256', $tinyPng),
            'uploaded_by' => $student->id,
        ]);

        $sigDoc = ApplicationDocument::query()->create([
            'application_id' => $app->id,
            'type' => DocumentType::Signature,
            'state' => DocumentState::Active,
            'disk' => 'local',
            'path' => 'private/test/sig.png',
            'original_name' => 'sig.png',
            'mime' => 'image/png',
            'size_bytes' => strlen($tinyPng),
            'sha256' => hash('sha256', $tinyPng),
            'uploaded_by' => $registrar->id,
        ]);

        Claim::query()->create([
            'application_id' => $app->id,
            'claim_schedule_id' => $schedule->id,
            'verified_by' => $registrar->id,
            'verified_at' => now(),
            'second_verification' => SecondVerificationStatus::PhotoValid,
            'info_check_passed' => true,
            'signature_document_id' => $sigDoc->id,
        ]);

        $this->actingAs($registrar)->post("/registrar/printing/{$app->public_id}/jobs", [
            'driver' => 'browser',
        ])->assertRedirect();

        $job = $app->printJobs()->latest('id')->firstOrFail();
        $pdfResp = $this->actingAs($registrar)->get("/registrar/printing/jobs/{$job->id}/pdf");
        $pdfResp->assertOk();
        $pdfResp->assertHeader('content-type', 'application/pdf');
    }
}
