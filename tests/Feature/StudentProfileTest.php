<?php

namespace Tests\Feature;

use Tests\TestCase;

class StudentProfileTest extends TestCase
{
    public function test_profile_displays_read_only_identity_before_editable_contact_preferences(): void
    {
        $response = $this->get('/student/profile');

        $response->assertOk()
            ->assertSeeTextInOrder([
                'Official student record',
                'Read-only',
                'Juan Miguel Dela Cruz Santos',
                '2024-10352',
                'Contact preferences',
                'Contact number',
                'Portal notifications',
                'CvSU Gmail notifications',
                'Coming soon',
                'Password',
                'Prototype only',
            ])
            ->assertSee('type="tel"', false)
            ->assertSeeText('Preview only')
            ->assertDontSee('SMS notifications');
    }
}
