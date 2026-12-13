<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
    }
}
