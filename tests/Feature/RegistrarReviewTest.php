<?php

namespace Tests\Feature;

use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrarReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrar_review_displays_submitted_e_signature_for_verification(): void
    {
        $registrar = User::factory()->registrar()->create();
        $application = Application::factory()->create();
        ApplicationDocument::factory()->create([
            'application_id' => $application->id,
            'type' => DocumentType::Signature,
            'mime' => 'image/png',
        ]);

        $response = $this->actingAs($registrar)->get('/registrar/verification/review?application='.$application->public_id);

        $response->assertOk();
        $response->assertSee('Submitted e-signature');
        $response->assertSee('E-signature is clear and readable');
    }
}
