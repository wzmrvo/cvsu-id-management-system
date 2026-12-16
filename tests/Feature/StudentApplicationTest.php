<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ClaimingSlot;
use App\Models\EnrollmentRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StudentApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_application_requires_student_number_lookup_before_record_fields(): void
    {
        $student = User::factory()->create();
        $response = $this->actingAs($student)->get('/student/application');

        $response->assertOk();
        $response->assertSee('Find your official CvSU record');
        $response->assertSee('Find my CvSU record');
        $response->assertSee('recordMatched');
        $this->assertSame(1, substr_count($response->getContent(), 'x-on:click="back()"'));
    }

    public function test_claimed_id_student_is_prompted_for_lost_id_and_blocked_from_new_id_type(): void
    {
        $student = User::factory()->create(['student_number' => '202499501']);
        EnrollmentRecord::factory()->create(['student_number' => '202499501']);

        Application::factory()->create([
            'user_id' => $student->id,
            'student_number' => '202499501',
            'status' => ApplicationStatus::Claimed,
        ]);

        $page = $this->actingAs($student)->get('/student/application');
        $page->assertOk();
        $page->assertSee('Did you lose or damage your student ID?');
        $page->assertSee('Yes — Apply for Lost ID Replacement');
        $page->assertDontSee("x-on:click=\"appType = 'new'\"", false);

        $slot = ClaimingSlot::query()->create([
            'slot_date' => now()->addDays(3)->toDateString(),
            'label' => 'AM',
            'starts_at' => '08:00:00',
            'ends_at' => '12:00:00',
            'capacity' => 60,
            'booked_count' => 0,
            'is_open' => true,
        ]);

        $pngBytes = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        $this->actingAs($student)->post('/student/application', [
            'type' => 'new',
            'student_number' => '202499501',
            'last_name' => 'Student',
            'first_name' => 'Test',
            'program' => 'BSIT',
            'sex' => 'Male',
            'blood_type' => 'O+',
            'province' => 'Cavite',
            'city_municipality' => 'Indang',
            'barangay' => 'Bancod',
            'street_address' => '123 Main',
            'guardian_name' => 'Guardian Name',
            'guardian_contact' => '09171234567',
            'claiming_slot_id' => $slot->id,
            'photo' => UploadedFile::fake()->createWithContent('photo.png', $pngBytes),
            'signature_file' => UploadedFile::fake()->createWithContent('sig.png', $pngBytes),
            'agree' => '1',
            'consents' => [
                'id_application_processing' => '1',
                'photo_and_signature_processing' => '1',
                'enrollment_data_verification' => '1',
                'guardian_information' => '1',
                'claiming_and_printing' => '1',
            ],
        ])->assertSessionHasErrors('type');
    }
}
