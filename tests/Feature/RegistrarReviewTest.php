<?php

namespace Tests\Feature;

use Tests\TestCase;

class RegistrarReviewTest extends TestCase
{
    public function test_registrar_review_displays_submitted_e_signature_for_verification(): void
    {
        $response = $this->get('/registrar/verification/review');

        $response->assertOk();
        $response->assertSee('Submitted e-signature');
        $response->assertSee('E-signature is clear and readable');
        $response->assertSee('Zoom');
    }
}
