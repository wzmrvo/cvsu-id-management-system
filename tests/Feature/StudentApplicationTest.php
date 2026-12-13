<?php

namespace Tests\Feature;

use Tests\TestCase;

class StudentApplicationTest extends TestCase
{
    public function test_student_application_requires_student_number_lookup_before_record_fields(): void
    {
        $response = $this->get('/student/application');

        $response->assertOk();
        $response->assertSee('Find your official CvSU record');
        $response->assertSee('Find my CvSU record');
        $response->assertSee('recordMatched');
    }
}
