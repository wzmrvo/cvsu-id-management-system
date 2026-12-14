<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DirectEmailModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_cannot_access_staff_formal_email_module(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);

        $this->actingAs($student)->get('/registrar/email')->assertForbidden();
        $this->actingAs($student)->get('/admin/email')->assertForbidden();
        $this->actingAs($student)->post('/registrar/email', [])->assertForbidden();
    }

    public function test_registrar_can_send_formal_email_to_student_and_log_delivery(): void
    {
        Mail::fake();

        $registrar = User::factory()->registrar()->create(['email' => 'registrar@cvsu.edu.ph']);
        $student = User::factory()->create(['name' => 'Daniel Cruza', 'email' => 'daniel.cruza@cvsu.edu.ph']);

        $this->actingAs($registrar)->get('/registrar/email')->assertOk()->assertSee('Formal Email');

        $this->actingAs($registrar)->post('/registrar/email', [
            'recipient_public_id' => $student->public_id,
            'subject' => 'Official ID Claiming Notice',
            'body' => 'Please claim your ID card at the Registrar Office.',
            'include_sign_in_button' => '1',
        ])->assertRedirect();

        $log = NotificationLog::query()->where('template', 'direct_formal_email')->firstOrFail();
        $this->assertSame($student->id, $log->user_id);
        $this->assertSame('sent', $log->status);
    }

    public function test_admin_can_send_formal_email_to_unlisted_cvsu_address_only(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin, 'email' => 'admin@cvsu.edu.ph']);

        $this->actingAs($admin)->get('/admin/email')->assertOk()->assertSee('Formal Email');

        $this->actingAs($admin)->post('/admin/email', [
            'typed_email' => 'external.person@gmail.com',
            'subject' => 'Disallowed Domain',
            'body' => 'Should be rejected for non-cvsu domain.',
        ])->assertSessionHasErrors('recipient_public_id');

        $this->actingAs($admin)->post('/admin/email', [
            'typed_email' => 'faculty.member@cvsu.edu.ph',
            'subject' => 'Official University Notice',
            'body' => 'Welcome to the CvSU ID Portal.',
        ])->assertRedirect();

        $log = NotificationLog::query()->where('template', 'direct_formal_email')->firstOrFail();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('sent', $log->status);
    }
}
