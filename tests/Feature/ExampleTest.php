<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_registrar_cannot_assign_a_claiming_schedule(): void
    {
        $this->get('/registrar/schedule')->assertStatus(404);
        $this->get('/registrar/schedule/confirmed')->assertStatus(404);
    }

    public function test_student_application_and_schedule_routes_are_available(): void
    {
        $this->get('/student/application')->assertStatus(200);
        $this->get('/student/status')->assertStatus(200);
        $this->get('/student/schedule')->assertStatus(200);
    }
}
