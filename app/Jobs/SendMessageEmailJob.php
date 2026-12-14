<?php

namespace App\Jobs;

use App\Enums\MessageEmailStatus;
use App\Enums\MessageThreadKind;
use App\Jobs\Middleware\ThrottleNotificationMail;
use App\Models\MessageRecipient;
use App\Models\Setting;
use App\Services\Notifications\MailConfigGuard;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendMessageEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300, 1800];

    public string $channel = 'mail';

    public function __construct(public int $recipientId) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new ThrottleNotificationMail];
    }

    public function handle(MailConfigGuard $guard, NotificationDispatcher $dispatcher): void
    {
        $recipient = MessageRecipient::query()
            ->with(['message.thread', 'user'])
            ->find($this->recipientId);

        if ($recipient === null || $recipient->emailed_at !== null) {
            return;
        }

        $targetEmail = $recipient->user?->email ?? $recipient->recipient_email;
        if (empty($targetEmail) || ! filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        if ($recipient->user?->email_bounced_at !== null) {
            return;
        }

        $message = $recipient->message;
        $thread = $message->thread;
        $isAnnouncement = $thread->kind === MessageThreadKind::Announcement;
        $announcement = $isAnnouncement ? $message->announcement : null;

        $subjectInEmail = (bool) (Setting::getValue('messaging.subject_in_email', ['value' => false])['value'] ?? false);
        $subject = $isAnnouncement
            ? 'CvSU ID Portal: Announcement'
            : ($subjectInEmail ? 'CvSU ID Portal: '.$thread->subject : 'CvSU ID Portal: New message from the CvSU ID Office');

        $roleLabel = ucfirst($message->sender_role);
        $firstName = $recipient->user ? (explode(' ', trim($recipient->user->name))[0] ?: 'Student') : 'User';

        $summary = "Sent through the CvSU ID system by {$roleLabel}.";
        if ($isAnnouncement && $announcement?->contains_no_personal_data) {
            $nextStep = $message->body;
        } else {
            $nextStep = 'You have a new message from the CvSU ID Office. Sign in to the portal to read and reply.';
        }

        $actionPath = match ($recipient->user?->role?->value) {
            'registrar' => "/registrar/messages/{$thread->public_id}",
            'admin' => "/admin/messages/{$thread->public_id}",
            default => "/student/messages/{$thread->public_id}",
        };

        $actionUrl = $recipient->user !== null ? $guard->appUrl($actionPath) : $guard->appUrl('/sign-in');

        Mail::send(
            ['emails.application-status', 'emails.application-status-text'],
            [
                'firstName' => $firstName,
                'title' => $isAnnouncement ? 'Portal Announcement' : 'New Message Notification',
                'summary' => $summary,
                'nextStep' => $nextStep,
                'ctaLabel' => 'Open Messages in Portal',
                'actionUrl' => $actionUrl,
                'referenceNo' => null,
                'slotDate' => null,
                'slotTime' => null,
                'slotLabel' => null,
                'location' => null,
                'remarks' => null,
                'deadline' => null,
                'replyTo' => $guard->replyToAddress(),
                'officeName' => __('notifications.office_name'),
                'officeContact' => __('notifications.office_contact'),
                'logoPath' => public_path('images/cvsu-logo.png'),
            ],
            function ($mail) use ($targetEmail, $subject, $guard): void {
                $mail->to($targetEmail)
                    ->from((string) config('mail.from.address', 'noreply@cvsu.edu.ph'), $guard->senderName())
                    ->subject($subject);
            },
        );

        $recipient->update(['emailed_at' => now(), 'email_error' => null]);
        $message->update(['email_status' => MessageEmailStatus::Sent]);
        $dispatcher->incrementDailySendCount();
    }

    public function failed(Throwable $exception): void
    {
        $sanitized = Str::limit(
            preg_replace('/\s+/', ' ', strip_tags($exception->getMessage())) ?: 'Email delivery failed.',
            240,
        );

        $recipient = MessageRecipient::query()->with('message')->find($this->recipientId);
        if ($recipient === null) {
            return;
        }

        $recipient->update(['email_error' => $sanitized]);
        $recipient->message?->update(['email_status' => MessageEmailStatus::Failed]);
    }
}
