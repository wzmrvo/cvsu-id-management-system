<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_displays_authenticated_student_identity(): void
    {
        $student = User::factory()->create([
            'name' => 'Loraine Demo Student',
            'student_number' => 'DEMO-2026-555',
        ]);

        $response = $this->actingAs($student)->get('/student/profile');

        $response->assertOk()
            ->assertSeeTextInOrder([
                'Official student record',
                'Read-only',
                'Loraine Demo Student',
                'DEMO-2026-555',
            ]);
    }
}
