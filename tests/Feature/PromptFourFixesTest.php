<?php

namespace Tests\Feature;

use App\Enums\AcademicStatus;
use App\Enums\ApplicationStatus;
use App\Enums\ClaimScheduleStatus;
use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Enums\PrintJobDriver;
use App\Enums\PrintJobStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\CardTemplate;
use App\Models\Claim;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\PrintJob;
use App\Models\StudentAccountSetting;
use App\Models\User;
use App\Services\Printing\CardRenderer;
use App\Services\Printing\PrintJobService;
use Database\Seeders\CardTemplateSeeder;
use Database\Seeders\LegalDocumentSeeder;
use Database\Seeders\SettingsSeeder;
use DomainException;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PromptFourFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        $this->seed(CardTemplateSeeder::class);
    }

    public function test_fix_1_print_job_does_not_persist_when_renderer_throws_and_missing_pdf_streams_gracefully(): void
    {
        $registrar = User::factory()->create(['role' => UserRole::Registrar]);
        $student = User::factory()->create(['role' => UserRole::Student]);
        $app = Application::factory()->create([
            'user_id' => $student->id,
            'status' => ApplicationStatus::Scheduled,
        ]);
        $sig = ApplicationDocument::query()->create([
            'application_id' => $app->id,
            'type' => DocumentType::Signature,
            'disk' => 'local',
            'path' => 'sig.png',
            'original_name' => 'sig.png',
            'mime' => 'image/png',
            'size_bytes' => 10,
            'sha256' => hash('sha256', 'sig'),
            'state' => DocumentState::Active,
            'uploaded_by' => $student->id,
        ]);
        $schedule = ClaimSchedule::factory()->create(['application_id' => $app->id]);
        Claim::factory()->create([
            'application_id' => $app->id,
            'claim_schedule_id' => $schedule->id,
            'info_check_passed' => true,
            'signature_document_id' => $sig->id,
        ]);

        $this->mock(CardRenderer::class, function ($mock): void {
            $mock->shouldReceive('renderToPrivatePdf')->once()->andThrow(new DomainException('Could not generate the CR80 print PDF (ref: test-uuid).'));
        });

        try {
            app(PrintJobService::class)->createJob($app, $registrar, PrintJobDriver::Browser);
            $this->fail('Expected DomainException');
        } catch (DomainException $e) {
            $this->assertStringContainsString('ref: test-uuid', $e->getMessage());
        }

        $this->assertSame(0, PrintJob::query()->count());

        $job = PrintJob::query()->create([
            'application_id' => $app->id,
            'card_template_id' => CardTemplate::query()->first()->id,
            'template_version' => 1,
            'requested_by' => $registrar->id,
            'driver' => PrintJobDriver::Browser,
            'printer_name' => 'Test',
            'status' => PrintJobStatus::Queued,
            'file_path' => 'missing/file.pdf',
            'file_sha256' => hash('sha256', 'missing'),
        ]);

        $this->actingAs($registrar)
            ->get(route('registrar.printing.pdf', $job))
            ->assertRedirect()
            ->assertSessionHasErrors('print');
    }

    public function test_fix_2_registrar_preview_pdf_streams_valid_pdf_without_creating_print_job(): void
    {
        $registrar = User::factory()->create(['role' => UserRole::Registrar]);
        $student = User::factory()->create(['role' => UserRole::Student]);
        $app = Application::factory()->create([
            'user_id' => $student->id,
            'status' => ApplicationStatus::Submitted,
        ]);

        $res = $this->actingAs($registrar)
            ->get(route('registrar.verification.preview-pdf', $app));

        $res->assertOk();
        $res->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $res->getContent());
        $this->assertSame(0, PrintJob::query()->count());

        $this->actingAs($registrar)
            ->get(route('registrar.verification.review', ['application' => $app->public_id]))
            ->assertOk()
            ->assertSee('Front & Back')
            ->assertDontSee('Front &amp;amp; Back', false);
    }

    public function test_fix_3_full_request_correction_flagged_only_loop(): void
    {
        Storage::fake('local');

        $registrar = User::factory()->create(['role' => UserRole::Registrar]);
        $student = User::factory()->create(['role' => UserRole::Student]);
        $app = Application::factory()->create([
            'user_id' => $student->id,
            'status' => ApplicationStatus::Submitted,
            'correction_round' => 0,
        ]);

        $oldSig = ApplicationDocument::query()->create([
            'application_id' => $app->id,
            'type' => DocumentType::Signature,
            'disk' => 'local',
            'path' => 'old-sig.png',
            'original_name' => 'old-sig.png',
            'mime' => 'image/png',
            'size_bytes' => 100,
            'sha256' => hash('sha256', 'old'),
            'state' => DocumentState::Active,
            'uploaded_by' => $student->id,
        ]);

        // Registrar requests correction flagging only signature + guardian
        $this->actingAs($registrar)->post(route('registrar.verification.decide', $app), [
            'decision' => 'needs_correction',
            'remarks' => 'Please upload a clearer signature and update guardian name.',
            'flagged_items' => ['signature', 'guardian'],
        ])->assertRedirect();

        $app->refresh();
        $this->assertSame(ApplicationStatus::NeedsCorrection, $app->status);

        // Editing unflagged field (address) must be rejected
        $this->actingAs($student)->post(route('student.application.resubmit', $app), [
            'street_address' => 'Unauthorized Address Change',
        ])->assertSessionHasErrors('resubmit');

        // Editing flagged fields succeeds
        $newSig = UploadedFile::fake()->image('new-sig.png', 300, 120);
        $this->actingAs($student)->post(route('student.application.resubmit', $app), [
            'signature_file' => $newSig,
            'guardian_name' => 'Updated Guardian Name',
        ])->assertRedirect(route('student.status'));

        $app->refresh();
        $this->assertSame(ApplicationStatus::Submitted, $app->status);
        $this->assertSame(1, $app->correction_round);
        $this->assertSame('Updated Guardian Name', $app->guardian_name);
        $this->assertSame(DocumentState::Superseded, $oldSig->refresh()->state);
    }

    public function test_fix_4_real_forgot_and_reset_password_flow(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => UserRole::Student,
            'email' => 'reset.student@cvsu.edu.ph',
            'password' => Hash::make('OldPassword123!'),
        ]);

        // Generic response for unknown email
        $this->post(route('password.email'), ['email' => 'nobody@cvsu.edu.ph'])
            ->assertRedirect()
            ->assertSessionHas('status');

        // Real user receives ResetPassword notification
        $this->post(route('password.email'), ['email' => 'reset.student@cvsu.edu.ph'])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);

        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk();

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPassword123!', $user->refresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.password_reset_completed']);
    }

    public function test_fix_5_admin_delete_account_uses_trash_flow(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $student = User::factory()->create(['role' => UserRole::Student, 'student_number' => '202499888']);
        $setting = StudentAccountSetting::query()->create([
            'student_number' => '202499888',
            'user_id' => $student->id,
            'academic_status' => AcademicStatus::Enrolled,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.students.destroy', $setting), [
                'reason' => 'Fix 5 verification',
                'typed_confirm' => 'DELETE',
            ])
            ->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $student->id]);
        $this->assertSoftDeleted('student_account_settings', ['id' => $setting->id]);
    }

    public function test_student_can_withdraw_scheduled_application_to_trash_and_release_slot(): void
    {
        $this->seed(LegalDocumentSeeder::class);

        $student = User::factory()->create(['role' => UserRole::Student, 'student_number' => '202499889']);
        $slot = ClaimingSlot::factory()->create(['capacity' => 10, 'booked_count' => 1]);
        $app = Application::factory()->create([
            'user_id' => $student->id,
            'student_number' => '202499889',
            'status' => ApplicationStatus::Scheduled,
        ]);
        $sched = ClaimSchedule::factory()->create([
            'application_id' => $app->id,
            'claiming_slot_id' => $slot->id,
            'status' => ClaimScheduleStatus::Scheduled,
        ]);

        $this->actingAs($student)
            ->delete(route('student.application.destroy', $app))
            ->assertRedirect(route('student.application'));

        $this->assertSoftDeleted('applications', ['id' => $app->id]);
        $this->assertSame(0, $slot->refresh()->booked_count);
        $this->assertDatabaseHas('activity_logs', ['action' => 'application.withdrawn_to_trash']);
        $this->assertDatabaseHas('legal_documents', ['version' => '1.2.0', 'is_current' => true]);
    }
}
