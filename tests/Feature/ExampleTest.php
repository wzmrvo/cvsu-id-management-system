<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_redirects_to_sign_in(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/sign-in');
    }

    public function test_registrar_cannot_assign_a_claiming_schedule(): void
    {
        $registrar = User::factory()->registrar()->create();

        $this->actingAs($registrar)->get('/registrar/schedule')->assertStatus(404);
        $this->actingAs($registrar)->get('/registrar/schedule/confirmed')->assertStatus(404);
    }

    public function test_student_application_and_schedule_routes_are_available(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/student/application')->assertStatus(200);
        $this->actingAs($student)->get('/student/status')->assertStatus(200);
        $this->actingAs($student)->get('/student/schedule')->assertStatus(200);
    }
}
