<?php

namespace Tests\Feature;

use Tests\TestCase;

class StudentApplicationTest extends TestCase
{
    public function test_student_application_prefills_and_marks_cv_s_u_identity_fields(): void
    {
        $response = $this->get('/student/application');

        $response->assertOk();
        $response->assertSee('Prefilled from your CvSU student record');
        $response->assertSee('2024-10352');
        $response->assertSee('Juan Miguel');
        $response->assertSee('Dela Cruz');
        $response->assertSee('Santos');
    }
}
