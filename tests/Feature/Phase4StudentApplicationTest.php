<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ApplicationType;
use App\Enums\ClaimScheduleStatus;
use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ClaimingSlot;
use App\Models\EnrollmentRecord;
use App\Models\User;
use App\Services\PhotoQualityChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase4StudentApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function makeSquareJpeg(int $size = 400): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'idphoto').'.jpg';

        if (function_exists('imagejpeg')) {
            $img = imagecreatetruecolor($size, $size);
            $white = imagecolorallocate($img, 255, 255, 255);
            imagefill($img, 0, 0, $white);
            imagejpeg($img, $tmp, 90);
            imagedestroy($img);
        } else {
            // Minimal valid JPEG (SOI + APP0 JFIF + SOF0 with exact $size x $size + EOI)
            $sof0 = pack('CCnCnnCCCC', 0xFF, 0xC0, 11, 8, $size, $size, 1, 1, 0x11, 0);
            $jpeg = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00".$sof0."\xFF\xD9";
            file_put_contents($tmp, $jpeg);
        }

        return new UploadedFile($tmp, 'photo.jpg', 'image/jpeg', null, true);
    }

    private function makePng(int $width = 300, int $height = 100): UploadedFile
    {
        $img = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($img, 255, 255, 255);
        imagefill($img, 0, 0, $white);
        $tmp = tempnam(sys_get_temp_dir(), 'sig').'.png';
        imagepng($img, $tmp);
        imagedestroy($img);

        return new UploadedFile($tmp, 'signature.png', 'image/png', null, true);
    }

    public function test_student_can_submit_new_id_application_with_provisional_hold(): void
    {
        Storage::fake('local');

        $student = User::factory()->create(['student_number' => 'DEMO-2026-100']);
        EnrollmentRecord::factory()->create(['student_number' => 'DEMO-2026-100']);
        $slot = ClaimingSlot::factory()->create([
            'slot_date' => now()->addDays(4)->toDateString(),
            'capacity' => 60,
            'booked_count' => 0,
        ]);

        $badPhoto = $this->makeSquareJpeg(150);
        $check = app(PhotoQualityChecker::class)->inspect($badPhoto);
        $this->assertFalse($check['ok'], 'Expected 150x150 photo to fail: '.json_encode($check));

        $response = $this->actingAs($student)->post('/student/application', [
            'type' => 'new',
            'student_number' => 'DEMO-2026-100',
            'last_name' => 'Santos',
            'first_name' => 'Demo',
            'middle_name' => 'A.',
            'program' => 'Bachelor of Science in Information Technology',
            'sex' => 'Female',
            'blood_type' => 'O+',
            'province' => 'Cavite',
            'city_municipality' => 'Tanza',
            'barangay' => 'Sahud-Ulan',
            'street_address' => 'Greenville Homes',
            'guardian_name' => 'Dana Sample',
            'guardian_contact' => '0908-000-0000',
            'claiming_slot_id' => $slot->id,
            'photo' => $this->makeSquareJpeg(400),
            'signature_file' => $this->makePng(),
            'agree' => '1',
            'consents' => [
                'id_application_processing' => '1',
                'photo_and_signature_processing' => '1',
                'enrollment_data_verification' => '1',
                'guardian_information' => '1',
                'claiming_and_printing' => '1',
            ],
        ]);

        $response->assertRedirect();
        $application = Application::query()->where('student_number', 'DEMO-2026-100')->firstOrFail();

        $this->assertSame(ApplicationStatus::Submitted, $application->status);
        $this->assertSame(ApplicationType::New, $application->type);
        $this->assertSame(1, $slot->fresh()->booked_count);
        $this->assertSame(ClaimScheduleStatus::ProvisionalHold, $application->activeSchedule->status);
        $this->assertNull($application->activeSchedule->reference_no);
        $this->assertCount(2, $application->documents);
    }

    public function test_lost_id_requires_affidavit_and_cashier_or_number(): void
    {
        Storage::fake('local');

        $student = User::factory()->create(['student_number' => 'DEMO-2026-101']);
        $slot = ClaimingSlot::factory()->create(['slot_date' => now()->addDays(4)->toDateString()]);

        $this->actingAs($student)->post('/student/application', [
            'type' => 'replacement',
            'student_number' => 'DEMO-2026-101',
            'last_name' => 'Reyes',
            'first_name' => 'Lost',
            'program' => 'BSIT',
            'sex' => 'Male',
            'blood_type' => 'A+',
            'province' => 'Cavite',
            'city_municipality' => 'Indang',
            'barangay' => 'Bancod',
            'street_address' => '100 Main St',
            'guardian_name' => 'Guardian',
            'guardian_contact' => '0917-000-0000',
            'claiming_slot_id' => $slot->id,
            'photo' => $this->makeSquareJpeg(400),
            'signature_file' => $this->makePng(),
            'agree' => '1',
            'consents' => [
                'id_application_processing' => '1',
                'photo_and_signature_processing' => '1',
                'enrollment_data_verification' => '1',
                'guardian_information' => '1',
                'claiming_and_printing' => '1',
                'lost_id_affidavit' => '1',
            ],
        ])->assertSessionHasErrors(['cashier_or_number', 'affidavit']);
    }

    public function test_small_or_non_square_photo_is_rejected(): void
    {
        Storage::fake('local');

        $student = User::factory()->create();
        $slot = ClaimingSlot::factory()->create(['slot_date' => now()->addDays(4)->toDateString()]);

        $badPhoto = $this->makeSquareJpeg(150);
        $check = app(PhotoQualityChecker::class)->inspect($badPhoto);
        $this->assertFalse($check['ok'], 'Expected 150x150 photo to fail: '.json_encode($check));

        $response = $this->actingAs($student)
            ->from('/student/application')
            ->post('/student/application', [
                'type' => 'new',
                'student_number' => $student->student_number,
                'last_name' => 'Test',
                'first_name' => 'BadPhoto',
                'program' => 'BSIT',
                'sex' => 'Female',
                'blood_type' => 'O',
                'province' => 'Cavite',
                'city_municipality' => 'Indang',
                'barangay' => 'Bancod',
                'street_address' => '100 Main St',
                'guardian_name' => 'Guardian',
                'guardian_contact' => '0917-000-0000',
                'claiming_slot_id' => $slot->id,
                'photo' => $this->makeSquareJpeg(150),
                'signature_file' => $this->makePng(),
                'agree' => '1',
                'consents' => [
                    'id_application_processing' => '1',
                    'photo_and_signature_processing' => '1',
                    'enrollment_data_verification' => '1',
                    'guardian_information' => '1',
                    'claiming_and_printing' => '1',
                ],
            ]);

        $response->assertRedirect('/student/application');
        $response->assertSessionHasErrors('application');
    }

    public function test_correction_resubmission_increments_round_and_supersedes_document(): void
    {
        Storage::fake('local');

        $student = User::factory()->create();
        $application = Application::factory()->create([
            'user_id' => $student->id,
            'status' => ApplicationStatus::NeedsCorrection,
            'correction_round' => 0,
        ]);
        $oldDoc = ApplicationDocument::factory()->create([
            'application_id' => $application->id,
            'type' => DocumentType::PhotoSubmitted,
            'state' => DocumentState::Active,
            'uploaded_by' => $student->id,
        ]);

        $this->actingAs($student)->post("/student/application/{$application->public_id}/resubmit", [
            'photo' => $this->makeSquareJpeg(400),
        ])->assertRedirect('/student/status');

        $application->refresh();
        $this->assertSame(ApplicationStatus::Submitted, $application->status);
        $this->assertSame(1, $application->correction_round);
        $this->assertSame(DocumentState::Superseded, $oldDoc->fresh()->state);
        $this->assertSame(2, $application->documents()->count());
    }

    public function test_student_cannot_access_another_students_private_document(): void
    {
        Storage::fake('local');

        $studentA = User::factory()->create();
        $studentB = User::factory()->create();
        $applicationB = Application::factory()->create(['user_id' => $studentB->id]);
        $docB = ApplicationDocument::factory()->create([
            'application_id' => $applicationB->id,
            'uploaded_by' => $studentB->id,
        ]);
        Storage::disk('local')->put($docB->path, 'secret-photo-bytes');

        $this->actingAs($studentA)->get("/student/documents/{$docB->id}")->assertForbidden();
        $this->actingAs($studentB)->get("/student/documents/{$docB->id}")->assertOk();
    }

    public function test_student_with_active_application_cannot_submit_another(): void
    {
        $student = User::factory()->create();
        Application::factory()->create([
            'user_id' => $student->id,
            'status' => ApplicationStatus::Scheduled,
        ]);

        $this->actingAs($student)
            ->get('/student/application')
            ->assertOk()
            ->assertSee('Your ID application is approved and scheduled for claiming')
            ->assertDontSee('Step 5');

        $slot = ClaimingSlot::factory()->create(['slot_date' => now()->addDays(4)->toDateString()]);

        $this->actingAs($student)
            ->post('/student/application', [
                'type' => 'new',
                'student_number' => $student->student_number,
                'last_name' => 'Test',
                'first_name' => 'Duplicate',
                'program' => 'BSIT',
                'sex' => 'Female',
                'blood_type' => 'O',
                'province' => 'Cavite',
                'city_municipality' => 'Indang',
                'barangay' => 'Bancod',
                'street_address' => '100 Main St',
                'guardian_name' => 'Guardian',
                'guardian_contact' => '0917-000-0000',
                'claiming_slot_id' => $slot->id,
                'photo' => $this->makeSquareJpeg(400),
                'signature_file' => $this->makePng(),
                'agree' => '1',
                'consents' => [
                    'id_application_processing' => '1',
                    'photo_and_signature_processing' => '1',
                    'enrollment_data_verification' => '1',
                    'guardian_information' => '1',
                    'claiming_and_printing' => '1',
                ],
            ])
            ->assertSessionHasErrors('application');
    }
}
