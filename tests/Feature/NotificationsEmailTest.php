<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ClaimScheduleStatus;
use App\Enums\UserRole;
use App\Events\ApplicationStatusChanged;
use App\Events\StaffAccountReviewed;
use App\Jobs\Middleware\ThrottleNotificationMail;
use App\Models\Application;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\NotificationLog;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ApplicationStatusNotification;
use App\Services\Notifications\MailConfigGuard;
use App\Services\Notifications\NotificationDispatcher;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationsEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_create_one_in_app_row_and_one_email_with_dedupe(): void
    {
        Notification::fake();

        $student = User::factory()->create(['email' => 'juan.delacruz@cvsu.edu.ph']);
        $application = Application::factory()->create([
            'user_id' => $student->id,
            'province' => 'Cavite',
            'city_municipality' => 'Indang',
            'barangay' => 'Bancod',
            'street_address' => '999 Secret Home Street',
            'guardian_name' => 'Secret Guardian Name',
            'guardian_contact' => '09179998888',
        ]);

        $events = [
            ['application_submitted', 'r0', false],
            ['application_needs_correction', 'r0', true],
            ['application_resubmitted', 'r1', false],
            ['application_approved', 'r1', true],
            ['application_rejected', 'r1', false],
            ['claiming_slot_confirmed', 's1', true],
            ['claiming_slot_missed', 's1', true],
            ['claiming_slot_rescheduled', 's2', false],
            ['claiming_slot_cancelled', 'd2026-12-20-s2', true],
            ['id_ready', 'p1', false],
            ['id_claimed', 'c1', false],
        ];

        foreach ($events as [$eventKey, $suffix, $high]) {
            ApplicationStatusChanged::dispatch($application, $eventKey, $suffix, ['reference_no' => 'CVSU-261215-001'], $high);
            // Duplicate dispatch with same key must be ignored
            ApplicationStatusChanged::dispatch($application, $eventKey, $suffix, ['reference_no' => 'CVSU-261215-001'], $high);
        }

        $this->assertSame(count($events), NotificationLog::query()->where('application_id', $application->id)->count());
        Notification::assertSentToTimes($student, ApplicationStatusNotification::class, count($events));

        $staff = User::factory()->registrar()->create(['email' => 'staff.member@cvsu.edu.ph']);
        StaffAccountReviewed::dispatch($staff, true);
        StaffAccountReviewed::dispatch($staff, true);
        Notification::assertSentToTimes($staff, ApplicationStatusNotification::class, 1);
    }

    public function test_nothing_is_sent_when_transaction_rolls_back(): void
    {
        Notification::fake();
        $student = User::factory()->create();
        $application = Application::factory()->create(['user_id' => $student->id]);

        try {
            DB::transaction(function () use ($application): void {
                ApplicationStatusChanged::dispatch($application, 'application_submitted', 'rollback-test');
                throw new Exception('Simulated rollback');
            });
        } catch (Exception) {
            // Expected
        }

        Notification::assertNothingSent();
        $this->assertSame(0, NotificationLog::query()->count());
    }

    public function test_email_body_excludes_forbidden_fields_and_includes_correction_remarks(): void
    {
        $student = User::factory()->create(['name' => 'Maria Santos', 'email' => 'maria.santos@cvsu.edu.ph']);
        $application = Application::factory()->create([
            'user_id' => $student->id,
            'street_address' => '123 Private Subdivision',
            'guardian_name' => 'Elena Santos',
            'guardian_contact' => '09981234567',
        ]);

        $notification = new ApplicationStatusNotification(
            logId: 1,
            eventKey: 'application_needs_correction',
            applicationId: $application->id,
            context: [
                'remarks' => 'Photo background must be plain white.',
                'deadline' => 'Dec 20, 2026',
            ],
            highPriority: true,
        );

        $mail = $notification->toMail($student);
        $html = view($mail->view[0], $mail->viewData)->render();
        $text = view($mail->view[1], $mail->viewData)->render();

        foreach ([$html, $text] as $body) {
            $this->assertStringContainsString('Maria', $body);
            $this->assertStringContainsString('Photo background must be plain white.', $body);
            $this->assertStringNotContainsString('123 Private Subdivision', $body);
            $this->assertStringNotContainsString('Elena Santos', $body);
            $this->assertStringNotContainsString('09981234567', $body);
            $this->assertStringNotContainsString('private/applications', $body);
        }
    }

    public function test_reminder_command_is_idempotent(): void
    {
        Notification::fake();

        $student = User::factory()->create();
        $app = Application::factory()->create(['user_id' => $student->id, 'status' => ApplicationStatus::Scheduled]);
        $slot = ClaimingSlot::factory()->create(['slot_date' => now()->addDay()->toDateString()]);
        ClaimSchedule::create([
            'application_id' => $app->id,
            'claiming_slot_id' => $slot->id,
            'reference_no' => 'CVSU-261215-010',
            'status' => ClaimScheduleStatus::Scheduled,
            'active_key' => $app->id,
            'booked_at' => now(),
        ]);

        $this->artisan('notifications:send-reminders')->assertExitCode(0);
        $this->artisan('notifications:send-reminders')->assertExitCode(0);

        Notification::assertSentToTimes($student, ApplicationStatusNotification::class, 1);
    }

    public function test_queue_priorities_and_daily_cap_throttle_behave(): void
    {
        $high = new ApplicationStatusNotification(1, 'application_approved', 1, [], true);
        $low = new ApplicationStatusNotification(2, 'claiming_reminder', 1, [], false);

        $this->assertSame('notifications-high', $high->viaQueues()['mail']);
        $this->assertSame('notifications-low', $low->viaQueues()['mail']);

        Setting::query()->updateOrCreate(['key' => 'mail_settings'], [
            'value' => ['max_per_minute' => 20, 'max_per_day' => 1],
        ]);
        Cache::put('mail_daily_sent:'.now()->toDateString(), 1, 600);

        $released = false;
        $nextCalled = false;
        $fakeJob = new class($released)
        {
            public string $channel = 'mail';

            public function __construct(public bool &$released) {}

            public function release(int $delay): void
            {
                $this->released = true;
            }
        };

        (new ThrottleNotificationMail)->handle($fakeJob, function () use (&$nextCalled): void {
            $nextCalled = true;
        });

        $this->assertTrue($released);
        $this->assertFalse($nextCalled);
    }

    public function test_failure_keeps_in_app_notification_and_flags_permanent_bounce(): void
    {
        $student = User::factory()->create(['email' => 'bad.address@cvsu.edu.ph']);
        $app = Application::factory()->create(['user_id' => $student->id]);

        Queue::fake();
        app(NotificationDispatcher::class)->dispatch($student, 'application_approved', 'r0', $app, [], true);

        $log = NotificationLog::query()->firstOrFail();
        $notification = new ApplicationStatusNotification($log->id, 'application_approved', $app->id, [], true);
        $notification->failed(new Exception('550 5.1.1 User unknown'));

        $this->assertSame('bounced', $log->fresh()->status);
        $this->assertNotNull($student->fresh()->email_bounced_at);

        // Next notification still delivers in-app only
        $app->user->notifyNow(new ApplicationStatusNotification($log->id, 'application_approved', $app->id, [], true, false));
        $this->assertSame(1, $student->notifications()->count());
    }

    public function test_student_cannot_read_other_students_notifications_and_unread_mark_as_read_works(): void
    {
        $studentA = User::factory()->create();
        $studentB = User::factory()->create();
        $appB = Application::factory()->create(['user_id' => $studentB->id]);

        app(NotificationDispatcher::class)->dispatch($studentB, 'application_submitted', 'r0', $appB);
        $notifB = DatabaseNotification::query()->where('notifiable_id', $studentB->id)->firstOrFail();

        $this->actingAs($studentA)
            ->post("/student/notifications/{$notifB->id}/read")
            ->assertForbidden();

        $this->actingAs($studentB)
            ->get('/student/notifications')
            ->assertOk()
            ->assertSee('Application received');

        $this->assertSame(1, $studentB->unreadNotifications()->count());

        $this->actingAs($studentB)
            ->post("/student/notifications/{$notifB->id}/read")
            ->assertRedirect();

        $this->assertSame(0, $studentB->unreadNotifications()->count());
    }

    public function test_dev_guard_preview_route_and_https_links(): void
    {
        $originalEnv = app()->environment();

        // Non-production without MAIL_ALLOW_REAL forces log transport
        config(['mail.default' => 'smtp', 'mail.allow_real' => false, 'mail.dev_redirect' => null]);
        app()->detectEnvironment(fn () => 'local');
        app(MailConfigGuard::class)->enforceRuntimeGuard();
        $this->assertSame('log', config('mail.default'));

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get('/dev/mail-preview/application_approved')
            ->assertOk()
            ->assertSee('Application approved');

        app()->detectEnvironment(fn () => 'production');
        config(['app.url' => 'http://id.cvsu.edu.ph']);
        $this->assertSame('https://id.cvsu.edu.ph/student/status', app(MailConfigGuard::class)->appUrl('/student/status'));

        $this->actingAs($user)
            ->get('/dev/mail-preview/application_approved')
            ->assertNotFound();

        app()->detectEnvironment(fn () => $originalEnv);
    }

    public function test_admin_can_view_delivery_log_send_test_email_and_retry(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => UserRole::Admin, 'email' => 'admin@cvsu.edu.ph']);
        $student = User::factory()->create();
        $log = NotificationLog::query()->create([
            'user_id' => $student->id,
            'channel' => 'mail+database',
            'template' => 'application_approved',
            'dedupe_key' => 'test-retry-log',
            'status' => 'failed',
            'attempts' => 1,
            'error' => 'Temporary timeout',
        ]);

        $this->actingAs($admin)->get('/admin/notifications')->assertOk()->assertSee('application_approved');
        $this->actingAs($admin)->post('/admin/settings/test-email')->assertRedirect();
        Queue::fake();
        $this->actingAs($admin)->post("/admin/notifications/{$log->id}/retry")->assertRedirect();

        $this->assertSame('queued', $log->fresh()->status);
    }
}
