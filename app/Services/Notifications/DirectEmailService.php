<?php

namespace App\Services\Notifications;

use App\Models\NotificationLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use DomainException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class DirectEmailService
{
    public function __construct(
        private readonly MailConfigGuard $mailGuard,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Send a formal email from an Admin or Registrar to a registered user or allowed CvSU address.
     */
    public function send(
        User $sender,
        ?User $recipient,
        ?string $typedEmail,
        string $subject,
        string $body,
        bool $includeSignInButton = true,
        ?string $ip = null,
        ?string $userAgent = null,
    ): NotificationLog {
        $targetEmail = $this->resolveTargetEmail($sender, $recipient, $typedEmail);
        $cleanSubject = trim(preg_replace('/\s+/', ' ', strip_tags($subject)) ?? '');
        $cleanBody = trim(strip_tags($body));

        if ($cleanSubject === '' || $cleanBody === '') {
            throw new DomainException('Subject and message body are required.');
        }

        $firstName = $recipient !== null
            ? Str::before(trim($recipient->name), ' ')
            : 'Kabsuhenyo';

        $senderRoleLabel = $sender->isAdmin()
            ? 'System Administrator'
            : 'Office of the University Registrar · ID Processing Desk';

        $log = NotificationLog::query()->create([
            'user_id' => $recipient?->id ?? $sender->id,
            'application_id' => null,
            'channel' => 'email',
            'template' => 'direct_formal_email',
            'dedupe_key' => 'direct_email:'.Str::ulid(),
            'status' => 'pending',
            'attempts' => 1,
            'last_attempt_at' => now(),
        ]);

        $viewData = [
            'subject' => $cleanSubject,
            'firstName' => $firstName,
            'bodyLines' => preg_split("/\r\n|\r|\n/", $cleanBody) ?: [$cleanBody],
            'senderRoleLabel' => $senderRoleLabel,
            'includeSignInButton' => $includeSignInButton,
            'signInUrl' => $this->mailGuard->appUrl('/sign-in'),
            'officeName' => __('notifications.office_name'),
            'officeContact' => __('notifications.office_contact'),
            'logoPath' => public_path('images/cvsu-logo.png'),
        ];

        try {
            $fromAddress = (string) config('mail.from.address', 'noreply@cvsu.edu.ph');
            $fromName = $this->mailGuard->senderName();
            $replyTo = $this->mailGuard->replyToAddress();

            Mail::send(
                ['emails.formal-direct', 'emails.formal-direct-text'],
                $viewData,
                function ($message) use ($targetEmail, $cleanSubject, $fromAddress, $fromName, $replyTo): void {
                    $message->to($targetEmail)
                        ->from($fromAddress, $fromName)
                        ->subject($cleanSubject);

                    if ($replyTo !== null) {
                        $message->replyTo($replyTo);
                    }
                },
            );

            $log->update([
                'status' => 'sent',
                'sent_at' => now(),
                'error' => null,
            ]);

            $this->activityLogger->log('email.formal_sent', $sender, $recipient, [
                'notification_log_id' => $log->id,
                'recipient_domain' => Str::after($targetEmail, '@'),
            ], $ip, $userAgent);
        } catch (Throwable $e) {
            $sanitizedError = Str::limit(preg_replace('/[\r\n]+/', ' ', $e->getMessage()) ?? 'SMTP error', 240);

            $log->update([
                'status' => 'failed',
                'error' => $sanitizedError,
            ]);

            $this->activityLogger->log('email.formal_failed', $sender, $recipient, [
                'notification_log_id' => $log->id,
                'recipient_domain' => Str::after($targetEmail, '@'),
            ], $ip, $userAgent);
        }

        return $log->fresh();
    }

    private function resolveTargetEmail(User $sender, ?User $recipient, ?string $typedEmail): string
    {
        if ($recipient !== null) {
            if (! $recipient->is_active) {
                throw new DomainException('Cannot send formal email to a deactivated account.');
            }

            return strtolower(trim($recipient->email));
        }

        if ($typedEmail === null || trim($typedEmail) === '') {
            throw new DomainException('Please select a recipient or enter a valid email address.');
        }

        if (! $sender->isAdmin()) {
            throw new DomainException('Only administrators may send to an unlisted CvSU email address.');
        }

        $normalized = strtolower(trim($typedEmail));
        if (! filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Please enter a valid email address.');
        }

        $allowed = Setting::getValue('mail.allowed_domains', ['domains' => ['cvsu.edu.ph']])['domains'] ?? ['cvsu.edu.ph'];
        $domain = Str::after($normalized, '@');
        if (! in_array($domain, array_map('strtolower', $allowed), true)) {
            throw new DomainException('Typed email addresses must belong to an allowed CvSU domain.');
        }

        return $normalized;
    }
}
