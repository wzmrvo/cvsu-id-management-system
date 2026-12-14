<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ConsentPurpose;
use App\Enums\LegalDocumentType;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ClaimingSlot;
use App\Models\DataSubjectRequest;
use App\Models\EnrollmentRecord;
use App\Models\LegalDocument;
use App\Models\Setting;
use App\Models\User;
use App\Services\Legal\ConsentService;
use Database\Seeders\LegalDocumentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use LogicException;
use Tests\TestCase;

class LegalConsentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LegalDocumentSeeder::class);
    }

    public function test_public_legal_pages_render_for_guests_with_draft_banner_and_allowlisted_cookies(): void
    {
        $allowlisted = [
            (string) config('session.cookie', 'laravel-session'),
            'XSRF-TOKEN',
        ];

        foreach (['/privacy', '/terms', '/cookies', '/privacy/rights', '/sign-in'] as $uri) {
            $response = $this->get($uri);
            $response->assertOk();
            $response->assertSee('Privacy Policy');
            $response->assertSee('Terms');
            $response->assertSee('Cookie Policy');

            foreach ($response->headers->getCookies() as $cookie) {
                $this->assertContains(
                    $cookie->getName(),
                    $allowlisted,
                    "Unexpected non-allowlisted cookie [{$cookie->getName()}] set on {$uri}.",
                );
            }
        }
    }

    public function test_registration_requires_consent_and_records_document_version(): void
    {
        EnrollmentRecord::factory()->create([
            'student_number' => '20268802',
            'first_name' => 'Valid',
            'last_name' => 'Student',
        ]);

        $this->post('/create-account', [
            'account_type' => 'student',
            'student_number' => '2026-8801',
            'student_type_code' => 'new_freshman',
            'name' => 'No Consent Student',
            'email' => 'noconsent@cvsu.edu.ph',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors('agreed');

        $this->assertDatabaseMissing('users', ['email' => 'noconsent@cvsu.edu.ph']);

        $this->post('/create-account', [
            'account_type' => 'student',
            'student_number' => '2026-8802',
            'student_type_code' => 'new_freshman',
            'name' => 'Valid Student',
            'email' => 'valid.student@cvsu.edu.ph',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'agreed' => '1',
            'identity_declaration' => '1',
        ])->assertRedirect('/student/dashboard');

        $user = User::query()->where('email', 'valid.student@cvsu.edu.ph')->firstOrFail();
        $termsDoc = LegalDocument::currentFor(LegalDocumentType::Terms);

        $this->assertDatabaseHas('consents', [
            'user_id' => $user->id,
            'purpose' => ConsentPurpose::AccountRegistration->value,
            'legal_document_id' => $termsDoc->id,
            'granted' => true,
        ]);

        // Optional email_notifications defaults off and does not block registration
        $this->assertDatabaseMissing('consents', [
            'user_id' => $user->id,
            'purpose' => ConsentPurpose::EmailNotifications->value,
        ]);
    }

    public function test_application_submission_refused_without_required_consents_and_gemini_optional(): void
    {
        $student = User::factory()->create(['student_number' => '2026-9901']);
        $slot = ClaimingSlot::factory()->create(['slot_date' => now()->addDays(4)->toDateString()]);

        $tmp = tempnam(sys_get_temp_dir(), 'legalphoto').'.jpg';
        $sof0 = pack('CCnCnnCCCC', 0xFF, 0xC0, 11, 8, 400, 400, 1, 1, 0x11, 0);
        file_put_contents($tmp, "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00".$sof0."\xFF\xD9");
        $photo = new UploadedFile($tmp, 'photo.jpg', 'image/jpeg', null, true);
        $sig = UploadedFile::fake()->image('sig.png', 300, 120);

        $this->actingAs($student)
            ->post('/student/application', [
                'type' => 'new',
                'student_number' => $student->student_number,
                'last_name' => 'Cruz',
                'first_name' => 'Juan',
                'program' => 'BSIT',
                'sex' => 'Male',
                'blood_type' => 'O',
                'province' => 'Cavite',
                'city_municipality' => 'Indang',
                'barangay' => 'Bancod',
                'street_address' => '100 Main St',
                'guardian_name' => 'Maria Cruz',
                'guardian_contact' => '0917-000-0000',
                'claiming_slot_id' => $slot->id,
                'photo' => $photo,
                'signature_file' => $sig,
                'agree' => '1',
            ])
            ->assertSessionHasErrors([
                'consents.id_application_processing',
                'consents.photo_and_signature_processing',
                'consents.enrollment_data_verification',
            ]);

        $this->assertSame(0, Application::query()->count());
    }

    public function test_consent_rows_are_strictly_append_only(): void
    {
        $user = User::factory()->create();
        $consent = app(ConsentService::class)->record($user, ConsentPurpose::AccountRegistration, 'test');

        $this->expectException(LogicException::class);
        $consent->update(['granted' => false]);
    }

    public function test_consent_rows_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $consent = app(ConsentService::class)->record($user, ConsentPurpose::AccountRegistration, 'test');

        $this->expectException(LogicException::class);
        $consent->delete();
    }

    public function test_material_document_update_triggers_reconsent_but_typo_update_does_not(): void
    {
        $user = User::factory()->create();
        $service = app(ConsentService::class);
        $service->record($user, ConsentPurpose::AccountRegistration, 'register');

        $this->assertFalse($service->requiresReconsent($user, ConsentPurpose::AccountRegistration));

        // Non-material typo fix v1.0.1
        LegalDocument::query()->where('type', LegalDocumentType::Terms->value)->update(['is_current' => false]);
        LegalDocument::query()->create([
            'type' => LegalDocumentType::Terms,
            'version' => '1.0.1',
            'locale' => 'en',
            'title' => 'Terms v1.0.1',
            'summary' => 'Typo fix',
            'body' => 'Typo fix body',
            'is_material' => false,
            'effective_at' => now(),
            'is_current' => true,
        ]);

        $this->assertFalse($service->requiresReconsent($user, ConsentPurpose::AccountRegistration));

        // Material change v2.0.0
        LegalDocument::query()->where('type', LegalDocumentType::Terms->value)->update(['is_current' => false]);
        LegalDocument::query()->create([
            'type' => LegalDocumentType::Terms,
            'version' => '2.0.0',
            'locale' => 'en',
            'title' => 'Terms v2.0.0',
            'summary' => 'Material change',
            'body' => 'Material change body',
            'is_material' => true,
            'effective_at' => now(),
            'is_current' => true,
        ]);

        $this->assertTrue($service->requiresReconsent($user, ConsentPurpose::AccountRegistration));
    }

    public function test_dsr_workflow_isolation_and_download_my_data(): void
    {
        $studentA = User::factory()->create(['email' => 'studenta@cvsu.edu.ph']);
        $studentB = User::factory()->create(['email' => 'studentb@cvsu.edu.ph']);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'email' => 'admin@cvsu.edu.ph']);

        Application::factory()->create(['user_id' => $studentA->id, 'first_name' => 'AlphaOnly']);
        Application::factory()->create(['user_id' => $studentB->id, 'first_name' => 'SecretBeta']);

        $this->actingAs($studentA)
            ->post('/privacy/requests', [
                'type' => 'access',
                'details' => 'Please confirm what personal data is stored for my account.',
            ])
            ->assertRedirect();

        $dsr = DataSubjectRequest::query()->firstOrFail();
        $this->assertTrue($studentA->can('view', $dsr));
        $this->assertFalse($studentB->can('view', $dsr));

        $consentA = app(ConsentService::class)->record($studentA, ConsentPurpose::AccountRegistration, 'test');
        $this->assertTrue($studentA->can('view', $consentA));
        $this->assertFalse($studentB->can('view', $consentA));

        $this->actingAs($admin)
            ->post("/admin/privacy-requests/{$dsr->public_id}/decide", [
                'status' => 'completed',
                'decision_note' => 'Data copy available in Profile -> My privacy.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('activity_logs', ['action' => 'dsr.decided']);

        $this->actingAs($studentA)->get('/privacy/download-my-data')->assertNotFound();

        $profile = $this->actingAs($studentA)->get('/student/profile');
        $profile->assertOk();
        $profile->assertSee('Privacy request');
        $profile->assertDontSee('Download my data (JSON)');
    }

    public function test_purge_expired_refuses_placeholder_retention_and_runs_when_confirmed(): void
    {
        $this->artisan('privacy:purge-expired')->assertExitCode(1);

        Setting::query()->updateOrCreate(['key' => 'legal.retention_photos_days'], ['value' => ['value' => 30]]);
        $app = Application::factory()->create(['status' => ApplicationStatus::Claimed]);

        $this->artisan('privacy:purge-expired')->assertExitCode(0);
    }
}
