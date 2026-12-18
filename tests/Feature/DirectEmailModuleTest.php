<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectEmailModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_cannot_access_compose_in_gmail_module(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);

        $this->actingAs($student)->get('/registrar/email')->assertForbidden();
        $this->actingAs($student)->get('/admin/email')->assertForbidden();
    }

    public function test_portal_smtp_send_route_is_removed_and_compose_in_gmail_renders_with_warning(): void
    {
        $registrar = User::factory()->registrar()->create(['email' => 'registrar@cvsu.edu.ph']);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'email' => 'admin@cvsu.edu.ph']);
        $student = User::factory()->create(['name' => 'Test Student', 'email' => 'test.student@cvsu.edu.ph']);

        $this->actingAs($registrar)->post('/registrar/email', [])->assertStatus(405);
        $this->actingAs($admin)->post('/admin/email', [])->assertStatus(405);

        $page = $this->actingAs($registrar)->get('/registrar/email');
        $page->assertOk();
        $page->assertSee('Compose in Gmail');
        $page->assertSee('Office of the University Registrar — Official Correspondence');
        $page->assertSee('Open in Gmail');
        $page->assertSee('Clear draft');
        $page->assertSee('This opens your own Gmail. The text goes to Google and is not recorded by this system.');
        $page->assertDontSee('Send via portal SMTP');
        $page->assertDontSee('1. Who');
        $page->assertDontSee('2. Topic');
        $page->assertDontSee('3. Review');
        $page->assertDontSee('Live email preview');

        // Log open writes event without subject/body/full typed email
        $this->actingAs($registrar)->postJson('/registrar/email/log-open', [
            'recipient_public_id' => $student->public_id,
            'preset' => 'ready_for_claiming',
        ])->assertOk();

        $log = ActivityLog::query()->where('action', 'email.gmail_compose_opened')->firstOrFail();
        $this->assertSame($student->public_id, $log->subject_id);
        $this->assertArrayNotHasKey('subject', $log->metadata ?? []);
        $this->assertArrayNotHasKey('body', $log->metadata ?? []);

        // Non-cvsu typed email is refused
        $this->actingAs($admin)->postJson('/admin/email/log-open', [
            'typed_email' => 'outsider@gmail.com',
        ])->assertStatus(422);

        // Admin sees Registrar quick-pick and System Administration letterhead; registrar does not
        $this->actingAs($admin)->get('/admin/email')
            ->assertOk()
            ->assertSee('System Administration — Official Correspondence')
            ->assertSee("switchMode('registrar')", false);
        $this->actingAs($registrar)->get('/registrar/email')
            ->assertOk()
            ->assertDontSee("switchMode('registrar')", false);

        // Search endpoint omits guardian, address, phone, and student_number
        $searchJson = $this->actingAs($registrar)->getJson('/registrar/email/users/search?role=student')
            ->assertOk()
            ->json('users.0');
        $this->assertArrayNotHasKey('guardian_name', $searchJson);
        $this->assertArrayNotHasKey('guardian_contact', $searchJson);
        $this->assertArrayNotHasKey('student_number', $searchJson);

        // Portal layout includes shared sign-out confirmation modal
        $this->actingAs($registrar)->get('/registrar/email')
            ->assertSee('Sign out?')
            ->assertSee('You will need to sign in again to continue.');
    }
}
