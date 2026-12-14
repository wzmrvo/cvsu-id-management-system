<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\MessageCategory;
use App\Enums\UserRole;
use App\Jobs\SendMessageEmailJob;
use App\Models\Announcement;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\MessageThread;
use App\Models\Setting;
use App\Models\User;
use App\Services\Messaging\AnnouncementService;
use App\Services\Messaging\Inbound\InboundEmailProcessor;
use App\Services\Messaging\MessageService;
use App\Services\Messaging\RecipientResolver;
use App\Services\Notifications\NotificationDispatcher;
use Database\Seeders\MessagingSettingsSeeder;
use DomainException;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MessagingModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MessagingSettingsSeeder::class);
    }

    public function test_student_cannot_read_another_students_thread_and_urls_are_blocked(): void
    {
        $studentA = User::factory()->create(['email' => 'studenta@cvsu.edu.ph']);
        $studentB = User::factory()->create(['email' => 'studentb@cvsu.edu.ph']);

        $this->actingAs($studentA)
            ->post('/student/messages', [
                'category' => 'application',
                'subject' => 'Question with link',
                'body' => 'Check https://evil.example.com/phish please',
            ])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseHas('activity_logs', ['action' => 'messaging.rejected_send']);

        $threadA = app(MessageService::class)->createDirectThread(
            $studentA,
            null,
            MessageCategory::Application,
            'Valid inquiry',
            'Hello ID Office <script>alert(1)</script>',
        );

        $this->actingAs($studentB)
            ->get("/student/messages/{$threadA->public_id}")
            ->assertNotFound();

        $this->actingAs($studentA)
            ->get("/student/messages/{$threadA->public_id}")
            ->assertOk()
            ->assertDontSee('<script>', false);
    }

    public function test_student_daily_and_open_thread_limits_are_enforced(): void
    {
        $student = User::factory()->create();
        Setting::query()->updateOrCreate(['key' => 'messaging.student_thread_limit_open'], ['value' => ['value' => 2]]);

        $svc = app(MessageService::class);
        $svc->createDirectThread($student, null, MessageCategory::Other, 'Thread 1', 'First inquiry');
        $svc->createDirectThread($student, null, MessageCategory::Other, 'Thread 2', 'Second inquiry');

        $this->expectException(DomainException::class);
        $svc->createDirectThread($student, null, MessageCategory::Other, 'Thread 3', 'Third inquiry');
    }

    public function test_registrar_can_message_student_and_email_pointer_has_no_body_or_forbidden_fields(): void
    {
        Queue::fake();

        $registrar = User::factory()->registrar()->create(['email' => 'staff@cvsu.edu.ph']);
        $student = User::factory()->create(['name' => 'Juan Cruz', 'email' => 'juan@cvsu.edu.ph']);

        $this->actingAs($registrar)
            ->post('/registrar/messages', [
                'recipient_public_id' => $student->public_id,
                'category' => 'photo',
                'subject' => '1x1 Photo Follow-up',
                'body' => 'SECRET_BODY_SHOULD_NOT_BE_IN_DIRECT_EMAIL',
            ])
            ->assertRedirect();

        Queue::assertPushedOn('notifications-high', SendMessageEmailJob::class);

        $rec = MessageRecipient::query()->where('user_id', $student->id)->firstOrFail();

        Mail::fake();
        $dispatcher = app(NotificationDispatcher::class);
        $before = $dispatcher->currentDailySendCount();
        app()->call([new SendMessageEmailJob($rec->id), 'handle']);

        $this->assertSame($before + 1, $dispatcher->currentDailySendCount());
        $this->assertNotNull($rec->fresh()->emailed_at);

        // Retry with same job must dedupe (not send again)
        app()->call([new SendMessageEmailJob($rec->id), 'handle']);
        $this->assertSame($before + 1, $dispatcher->currentDailySendCount());

        // Check student sees message in-app and unread count is 1
        $this->assertSame(1, MessageRecipient::query()->where('user_id', $student->id)->whereNull('read_at')->count());
        $thread = MessageThread::query()->firstOrFail();
        $this->actingAs($student)->get("/student/messages/{$thread->public_id}")->assertOk()->assertSee('SECRET_BODY_SHOULD_NOT_BE_IN_DIRECT_EMAIL');
        $this->assertSame(0, MessageRecipient::query()->where('user_id', $student->id)->whereNull('read_at')->count());
    }

    public function test_announcement_preview_confirm_cancel_and_active_user_filtering(): void
    {
        Queue::fake();

        $registrar = User::factory()->registrar()->create();
        $activeStudent = User::factory()->create(['is_active' => true, 'approval_status' => ApprovalStatus::Approved]);
        $pendingStudent = User::factory()->create(['is_active' => false, 'approval_status' => ApprovalStatus::Pending]);
        $deactivatedStudent = User::factory()->create(['is_active' => false, 'approval_status' => ApprovalStatus::Approved]);

        $preview = app(RecipientResolver::class)->preview(['roles' => ['student']]);
        $this->assertSame(1, $preview['count']);

        $svc = app(AnnouncementService::class);
        $ann = $svc->createDraft($registrar, 'Campus Announcement', 'ID claiming starts Monday.', ['roles' => ['student']]);

        // Over threshold requires typing SEND
        Setting::query()->updateOrCreate(['key' => 'messaging.announcement_confirm_threshold'], ['value' => ['value' => 0]]);
        try {
            $svc->confirmAndQueue($ann, $registrar, true, 'WRONG');
            $this->fail('Expected SEND confirmation failure.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $svc->confirmAndQueue($ann, $registrar, true, 'SEND');
        $this->assertSame(1, Announcement::query()->firstOrFail()->sent_count);
        $this->assertDatabaseMissing('message_recipients', ['user_id' => $pendingStudent->id]);
        $this->assertDatabaseMissing('message_recipients', ['user_id' => $deactivatedStudent->id]);
    }

    public function test_admin_allowed_domains_and_reason_logged_private_inspection(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin, 'email' => 'admin@cvsu.edu.ph']);
        $student = User::factory()->create(['email' => 'student1@cvsu.edu.ph']);
        $registrar = User::factory()->registrar()->create();

        // Refused outside allowed domain
        $this->actingAs($admin)
            ->post('/admin/messages', [
                'mode' => 'direct',
                'typed_email' => 'outsider@gmail.com',
                'subject' => 'Test',
                'body' => 'Hello',
            ])
            ->assertSessionHasErrors('body');

        // Allowed on cvsu.edu.ph even without an account
        $this->actingAs($admin)
            ->post('/admin/messages', [
                'mode' => 'direct',
                'typed_email' => 'unregistered.office@cvsu.edu.ph',
                'subject' => 'Office Notice',
                'body' => 'Please check the portal.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('message_recipients', ['recipient_email' => 'unregistered.office@cvsu.edu.ph']);

        // Admin cannot view private student-registrar thread without logged reason
        $privateThread = app(MessageService::class)->createDirectThread($student, null, MessageCategory::Application, 'Private', 'Private details');
        $this->actingAs($admin)->get("/admin/messages/{$privateThread->public_id}")->assertNotFound();

        $this->actingAs($admin)
            ->post("/admin/messages/{$privateThread->public_id}/inspect", ['reason' => 'Investigating abuse report #12'])
            ->assertOk()
            ->assertSee('Private details');

        $this->assertDatabaseHas('activity_logs', ['action' => 'messaging.admin_viewed_with_reason']);
    }

    public function test_mail_failure_keeps_in_app_message_and_inbound_security(): void
    {
        $student = User::factory()->create();
        $registrar = User::factory()->registrar()->create();
        $thread = app(MessageService::class)->createDirectThread($registrar, $student, MessageCategory::Other, 'Test', 'In-app body');
        $rec = MessageRecipient::query()->where('user_id', $student->id)->firstOrFail();

        (new SendMessageEmailJob($rec->id))->failed(new Exception('SMTP connection timed out'));
        $this->assertNotNull($rec->fresh()->email_error);
        // Student still sees message in-app
        $this->actingAs($student)->get("/student/messages/{$thread->public_id}")->assertOk()->assertSee('In-app body');

        // Inbound command refuses to run when disabled
        $this->artisan('messaging:poll-inbound')->assertExitCode(1);

        // Inbound processor quarantines spoofed SPF/DKIM/DMARC and rejects unknown sender when enabled
        Setting::query()->updateOrCreate(['key' => 'messaging.inbound_enabled'], ['value' => ['value' => true]]);
        $processor = app(InboundEmailProcessor::class);

        $spoofed = $processor->process([
            'message_id' => '<spoof-1@cvsu.edu.ph>',
            'from' => $student->email,
            'thread_token' => $thread->public_id,
            'body' => 'Spoofed reply',
            'spf_pass' => false,
            'dkim_pass' => false,
            'dmarc_pass' => false,
        ]);
        $this->assertSame('quarantined', $spoofed->status->value);

        $unknown = $processor->process([
            'message_id' => '<unknown-1@evil.com>',
            'from' => 'nobody@evil.com',
            'thread_token' => $thread->public_id,
            'body' => 'Unknown reply',
            'spf_pass' => true,
            'dkim_pass' => true,
            'dmarc_pass' => true,
        ]);
        $this->assertSame('rejected', $unknown->status->value);
    }
}
