<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ClaimScheduleStatus;
use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Enums\SecondVerificationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\CardTemplate;
use App\Models\Claim;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\Setting;
use App\Models\User;
use App\Services\Printing\CardRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IdCardSignatureSyncTest extends TestCase
{
    use RefreshDatabase;

    private function tinyPngBytes(): string
    {
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    }

    public function test_admin_signatory_data_uri_persists_when_local_file_is_deleted(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $dataUri = 'data:image/png;base64,'.base64_encode($this->tinyPngBytes());

        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'am_limit' => 60,
            'pm_limit' => 60,
            'reschedule_limit' => 1,
            'signatory_name' => 'EDWINA O. RODEROS, RPm',
            'signatory_title' => 'University Registrar',
            'signatory_signature_data' => $dataUri,
        ])->assertRedirect();

        $saved = Setting::getValue('registrar_signatory');
        $this->assertSame($dataUri, $saved['signature_data_uri'] ?? null);
        $this->assertNotEmpty($saved['signature_path'] ?? null);

        // Simulate container redeploy wiping ephemeral local files
        Storage::disk('local')->delete((string) $saved['signature_path']);
        $this->assertFalse(Storage::disk('local')->exists((string) $saved['signature_path']));

        // Endpoint still serves 200 image/png from persisted DB fallback
        $this->actingAs($admin)
            ->get(route('admin.settings.signatory-signature'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_live_id_card_preview_renders_saved_registrar_signature_and_term(): void
    {
        Storage::fake('local');

        $dataUri = 'data:image/png;base64,'.base64_encode($this->tinyPngBytes());
        Setting::query()->updateOrCreate(['key' => 'registrar_signatory'], [
            'value' => [
                'name' => 'EDWINA O. RODEROS, RPm',
                'title' => 'University Registrar',
                'signature_path' => null,
                'signature_data_uri' => $dataUri,
            ],
        ]);
        Setting::query()->updateOrCreate(['key' => 'academic.current_year'], ['value' => ['value' => '2026-2027']]);
        Setting::query()->updateOrCreate(['key' => 'academic.current_semester'], ['value' => ['value' => '2nd']]);

        $html = $this->blade('<x-ui.id-card-preview />');

        $html->assertSee(base64_encode($this->tinyPngBytes()), false);
        $html->assertSee('SECOND SEMESTER');
        $html->assertSee('AY 2026 - 2027');
    }

    public function test_card_renderer_embeds_student_claim_signature_and_signatory_fallback_into_cr80_pdf(): void
    {
        Storage::fake('local');

        $png = $this->tinyPngBytes();
        $dataUri = 'data:image/png;base64,'.base64_encode($png);

        Setting::query()->updateOrCreate(['key' => 'registrar_signatory'], [
            'value' => [
                'name' => 'EDWINA O. RODEROS, RPm',
                'title' => 'University Registrar',
                'signature_path' => 'private/signatories/missing-after-redeploy.png',
                'signature_data_uri' => $dataUri,
            ],
        ]);

        $template = CardTemplate::query()->create([
            'name' => 'CvSU Official',
            'version' => 1,
            'width_mm' => 53.98,
            'height_mm' => 85.60,
            'is_active' => true,
            'official_confirmed' => true,
            'layout' => ['campus' => 'Indang, Cavite'],
        ]);

        $student = User::factory()->create(['role' => UserRole::Student]);
        $registrar = User::factory()->registrar()->create();
        $app = Application::factory()->create([
            'user_id' => $student->id,
            'status' => ApplicationStatus::Scheduled,
            'academic_year' => '2026-2027',
            'semester' => '1st',
        ]);

        $photoPath = 'private/applications/'.$app->public_id.'/photo.png';
        $sigPath = 'private/applications/'.$app->public_id.'/sig.png';
        Storage::disk('local')->put($photoPath, $png);
        Storage::disk('local')->put($sigPath, $png);

        $photoDoc = ApplicationDocument::factory()->create([
            'application_id' => $app->id,
            'type' => DocumentType::PhotoSubmitted,
            'disk' => 'local',
            'path' => $photoPath,
            'mime' => 'image/png',
            'state' => DocumentState::Active,
        ]);

        $sigDoc = ApplicationDocument::factory()->create([
            'application_id' => $app->id,
            'type' => DocumentType::Signature,
            'disk' => 'local',
            'path' => $sigPath,
            'mime' => 'image/png',
            'state' => DocumentState::Active,
        ]);

        $slot = ClaimingSlot::query()->create([
            'slot_date' => now()->toDateString(),
            'label' => 'AM',
            'starts_at' => '08:00:00',
            'ends_at' => '12:00:00',
            'capacity' => 60,
            'booked_count' => 1,
            'is_open' => true,
        ]);

        $schedule = ClaimSchedule::query()->create([
            'application_id' => $app->id,
            'claiming_slot_id' => $slot->id,
            'reference_no' => 'CVSU-261217-001',
            'status' => ClaimScheduleStatus::Scheduled,
            'active_key' => 'active-'.$app->id,
            'issued_at' => now(),
        ]);

        Claim::query()->create([
            'application_id' => $app->id,
            'claim_schedule_id' => $schedule->id,
            'second_verification' => SecondVerificationStatus::PhotoValid,
            'info_check_passed' => true,
            'verified_by' => $registrar->id,
            'verified_at' => now(),
            'face_document_id' => $photoDoc->id,
            'signature_document_id' => $sigDoc->id,
        ]);

        $pdf = app(CardRenderer::class)->renderBinary($app->fresh(), $template);

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $pdf));

        $renderedHtml = view('pdf.id-card', [
            'application' => $app->fresh(),
            'template' => $template,
            'layout' => ['campus' => 'Indang, Cavite'],
            'fullName' => 'TEST STUDENT',
            'fullAddress' => 'INDANG, CAVITE',
            'semesterLabel' => 'FIRST SEMESTER',
            'academicYear' => '2026-2027',
            'logoDataUri' => null,
            'ribbonDataUri' => 'data:image/svg+xml;base64,ZmFrZQ==',
            'photoDataUri' => $dataUri,
            'signatureDataUri' => $dataUri,
            'signatoryName' => 'EDWINA O. RODEROS, RPm',
            'signatoryTitle' => 'University Registrar',
            'signatorySignatureDataUri' => $dataUri,
        ])->render();

        $this->assertStringContainsString('TRUTH · EXCELLENCE · SERVICE', $renderedHtml);
        $this->assertStringContainsString('FIRST SEMESTER', $renderedHtml);
        $this->assertStringContainsString('AY 2026 - 2027', $renderedHtml);
        $this->assertStringContainsString('VALIDATION PERIOD', $renderedHtml);
        $this->assertStringContainsString('(Library Sticker)', $renderedHtml);
        $this->assertStringContainsString('class="top-ribbon"', $renderedHtml);
        $this->assertStringContainsString('class="sig-img"', $renderedHtml);
        $this->assertStringContainsString('class="signatory-img"', $renderedHtml);
        $this->assertStringContainsString('class="emer-table"', $renderedHtml);
        $this->assertStringNotContainsString('accent-bar', $renderedHtml);
        $this->assertSame(3, substr_count($renderedHtml, $dataUri));
    }

    public function test_card_renderer_falls_back_to_sample_signature_svg_when_no_custom_signatory_is_saved(): void
    {
        Storage::fake('local');

        Setting::query()->updateOrCreate(['key' => 'registrar_signatory'], [
            'value' => [
                'name' => 'EDWINA O. RODEROS, RPm',
                'title' => 'University Registrar',
                'signature_path' => null,
                'signature_data_uri' => null,
            ],
        ]);

        $template = CardTemplate::query()->create([
            'name' => 'CvSU Official',
            'version' => 1,
            'width_mm' => 53.98,
            'height_mm' => 85.60,
            'is_active' => true,
            'official_confirmed' => true,
            'layout' => ['campus' => 'Indang, Cavite'],
        ]);

        $student = User::factory()->create(['role' => UserRole::Student]);
        $app = Application::factory()->create([
            'user_id' => $student->id,
            'status' => ApplicationStatus::Scheduled,
        ]);

        $pdf = app(CardRenderer::class)->renderBinary($app, $template);

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $pdf));
    }
}
