<?php

namespace App\Notifications;

use App\Jobs\Middleware\ThrottleNotificationMail;
use App\Models\NotificationLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\Notifications\MailConfigGuard;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Throwable;

class ApplicationStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300, 1800];

    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public int $logId,
        public string $eventKey,
        public ?int $applicationId = null,
        public array $context = [],
        public bool $highPriority = false,
        public bool $sendMail = true,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->sendMail ? ['database', 'mail'] : ['database'];
    }

    /**
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        $mailQueue = $this->highPriority ? 'notifications-high' : 'notifications-low';

        return [
            'database' => 'notifications-high',
            'mail' => $mailQueue,
        ];
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new ThrottleNotificationMail];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $guard = app(MailConfigGuard::class);
        $copy = $this->copyPayload();

        return [
            'log_id' => $this->logId,
            'event_key' => $this->eventKey,
            'application_id' => $this->applicationId,
            'title' => $copy['title'],
            'summary' => $copy['summary'],
            'next_step' => $copy['next_step'],
            'reference_no' => $this->context['reference_no'] ?? null,
            'action_url' => $guard->appUrl($this->defaultActionPath()),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $guard = app(MailConfigGuard::class);
        $copy = $this->copyPayload();
        $firstName = $this->firstName($notifiable);
        $actionUrl = $guard->appUrl($this->defaultActionPath());
        $replyTo = $guard->replyToAddress();

        $location = $this->context['location'] ?? (string) (Setting::getValue('claiming_location', [
            'text' => "Registrar's Office · ID Processing Desk, Main Campus, Indang, Cavite",
        ])['text'] ?? "Registrar's Office · ID Processing Desk");

        $mail = (new MailMessage)
            ->from((string) config('mail.from.address', 'noreply@cvsu.edu.ph'), $guard->senderName())
            ->subject($copy['subject'])
            ->view(['emails.application-status', 'emails.application-status-text'], [
                'firstName' => $firstName,
                'title' => $copy['title'],
                'summary' => $copy['summary'],
                'nextStep' => $copy['next_step'],
                'ctaLabel' => $copy['cta'],
                'actionUrl' => $actionUrl,
                'referenceNo' => $this->context['reference_no'] ?? null,
                'slotDate' => $this->context['slot_date'] ?? null,
                'slotTime' => $this->context['slot_time'] ?? null,
                'slotLabel' => $this->context['slot_label'] ?? null,
                'location' => $this->showLocation() ? $location : null,
                'remarks' => $this->showRemarks() ? ($this->context['remarks'] ?? null) : null,
                'deadline' => $this->context['deadline'] ?? null,
                'replyTo' => $replyTo,
                'officeName' => __('notifications.office_name'),
                'officeContact' => __('notifications.office_contact'),
                'logoPath' => public_path('images/cvsu-logo.png'),
            ]);

        if ($replyTo !== null) {
            $mail->replyTo($replyTo, $guard->senderName());
        }

        return $mail;
    }

    public function failed(Throwable $exception): void
    {
        $sanitized = Str::limit(
            preg_replace('/\s+/', ' ', strip_tags($exception->getMessage())) ?: 'Notification delivery failed.',
            240,
        );

        $isPermanent = str_contains(strtolower($sanitized), '550')
            || str_contains(strtolower($sanitized), '5.1.1')
            || str_contains(strtolower($sanitized), 'user unknown')
            || str_contains(strtolower($sanitized), 'invalid address')
            || str_contains(strtolower($sanitized), 'does not exist');

        $log = NotificationLog::query()->find($this->logId);
        if ($log === null) {
            return;
        }

        $log->update([
            'status' => $isPermanent ? 'bounced' : 'failed',
            'last_attempt_at' => now(),
            'bounced_at' => $isPermanent ? now() : $log->bounced_at,
            'error' => $sanitized,
        ]);

        if ($isPermanent) {
            User::query()->whereKey($log->user_id)->update(['email_bounced_at' => now()]);
        }
    }

    /**
     * @return array{subject: string, title: string, summary: string, next_step: string, cta: string}
     */
    private function copyPayload(): array
    {
        $ref = (string) ($this->context['reference_no'] ?? '');
        $key = "notifications.events.{$this->eventKey}";

        return [
            'subject' => __("{$key}.subject", ['reference' => $ref]),
            'title' => __("{$key}.title"),
            'summary' => __("{$key}.summary"),
            'next_step' => __("{$key}.next_step"),
            'cta' => __("{$key}.cta"),
        ];
    }

    private function firstName(object $notifiable): string
    {
        $full = trim((string) ($notifiable->name ?? 'Student'));
        $parts = preg_split('/\s+/', $full);

        return $parts !== false && isset($parts[0]) && $parts[0] !== '' ? $parts[0] : 'Student';
    }

    private function defaultActionPath(): string
    {
        if (! empty($this->context['action_path'])) {
            return (string) $this->context['action_path'];
        }

        return match ($this->eventKey) {
            'claiming_slot_confirmed',
            'claiming_slot_missed',
            'claiming_slot_rescheduled',
            'claiming_slot_cancelled',
            'claiming_reminder',
            'id_ready' => '/student/schedule',
            'staff_account_approved',
            'staff_account_rejected' => '/sign-in',
            default => '/student/status',
        };
    }

    private function showLocation(): bool
    {
        return in_array($this->eventKey, [
            'claiming_slot_confirmed',
            'claiming_slot_rescheduled',
            'claiming_reminder',
            'id_ready',
        ], true);
    }

    private function showRemarks(): bool
    {
        return in_array($this->eventKey, [
            'application_needs_correction',
            'application_rejected',
        ], true);
    }
}
