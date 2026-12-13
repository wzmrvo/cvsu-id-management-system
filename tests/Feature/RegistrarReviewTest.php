<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrarReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrar_review_displays_submitted_e_signature_for_verification(): void
    {
        $registrar = User::factory()->registrar()->create();
        $response = $this->actingAs($registrar)->get('/registrar/verification/review');

        $response->assertOk();
        $response->assertSee('Submitted e-signature');
        $response->assertSee('E-signature is clear and readable');
        $response->assertSee('Zoom');
    }
}
