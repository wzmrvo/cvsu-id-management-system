<?php

namespace App\Services\Messaging;

use App\Enums\ApprovalStatus;
use App\Enums\MessageCategory;
use App\Enums\MessageEmailStatus;
use App\Enums\MessageSource;
use App\Enums\MessageThreadKind;
use App\Enums\MessageThreadStatus;
use App\Enums\UserRole;
use App\Jobs\SendMessageEmailJob;
use App\Models\Application;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\MessageThread;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use DomainException;
use Illuminate\Support\Facades\DB;

class MessageService
{
    public function __construct(
        private readonly MessageSanitizer $sanitizer,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function createDirectThread(
        User $sender,
        ?User $recipient,
        MessageCategory $category,
        string $rawSubject,
        string $rawBody,
        ?Application $application = null,
        ?string $typedEmail = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): MessageThread {
        $this->ensureMessagingEnabled();
        $this->ensureActiveApproved($sender);

        $subject = $this->sanitizer->sanitizeSubject($rawSubject);

        try {
            $body = $this->sanitizer->sanitize($rawBody, $sender);
        } catch (DomainException $e) {
            $this->activityLogger->log('messaging.rejected_send', $sender, null, [
                'reason' => $e->getMessage(),
            ], $ip, $userAgent);
            throw $e;
        }

        if ($sender->isStudent()) {
            $this->enforceStudentLimits($sender);
            if ($application !== null && (int) $application->user_id !== (int) $sender->id) {
                throw new DomainException('You can only link your own ID application.');
            }
        }

        $targetEmail = null;
        if ($recipient === null && $typedEmail !== null) {
            if (! $sender->isAdmin()) {
                throw new DomainException('Only administrators may send to a typed CvSU email address.');
            }
            $normalized = strtolower(trim($typedEmail));
            $this->assertAllowedDomain($normalized);
            $recipient = User::query()->where('email', $normalized)->first();
            $targetEmail = $recipient === null ? $normalized : null;
        }

        if ($recipient !== null) {
            $this->ensureActiveApproved($recipient);
            if ($sender->isStudent() && $recipient->isStudent()) {
                throw new DomainException('Students cannot message other students.');
            }
        }

        return DB::transaction(function () use ($sender, $recipient, $targetEmail, $category, $subject, $body, $application, $ip, $userAgent): MessageThread {
            $thread = MessageThread::query()->create([
                'subject' => $subject,
                'category' => $category,
                'application_id' => $application?->id,
                'kind' => MessageThreadKind::Direct,
                'created_by' => $sender->id,
                'status' => MessageThreadStatus::Open,
                'last_message_at' => now(),
            ]);

            $shouldQueueEmail = $recipient !== null || $targetEmail !== null;

            $message = Message::query()->create([
                'thread_id' => $thread->id,
                'sender_id' => $sender->id,
                'sender_role' => $sender->role->value,
                'body' => $body,
                'is_system' => false,
                'email_status' => $shouldQueueEmail ? MessageEmailStatus::Queued : MessageEmailStatus::NotApplicable,
                'source' => MessageSource::Web,
            ]);

            if ($sender->isStudent()) {
                MessageRecipient::query()->create([
                    'message_id' => $message->id,
                    'user_id' => $sender->id,
                    'delivery' => 'in_app',
                    'read_at' => now(),
                    'dedupe_key' => "msg:{$message->id}:sender:{$sender->id}",
                ]);
                $this->notifyRegistrarsInApp($message);
            } elseif ($recipient !== null) {
                $rec = MessageRecipient::query()->create([
                    'message_id' => $message->id,
                    'user_id' => $recipient->id,
                    'recipient_email' => $recipient->email,
                    'delivery' => 'both',
                    'dedupe_key' => "msg:{$message->id}:user:{$recipient->id}",
                ]);

                SendMessageEmailJob::dispatch($rec->id)->onQueue('notifications-high')->afterCommit();
            } elseif ($targetEmail !== null) {
                $rec = MessageRecipient::query()->create([
                    'message_id' => $message->id,
                    'user_id' => null,
                    'recipient_email' => $targetEmail,
                    'delivery' => 'email',
                    'dedupe_key' => "msg:{$message->id}:email:".sha1($targetEmail),
                ]);

                SendMessageEmailJob::dispatch($rec->id)->onQueue('notifications-high')->afterCommit();
            }

            $this->activityLogger->log('messaging.thread_created', $sender, $thread, [
                'category' => $category->value,
                'recipient_count' => $shouldQueueEmail ? 1 : 0,
            ], $ip, $userAgent);

            return $thread->fresh();
        });
    }

    public function reply(
        MessageThread $thread,
        User $sender,
        string $rawBody,
        MessageSource $source = MessageSource::Web,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Message {
        $this->ensureMessagingEnabled();
        $this->ensureActiveApproved($sender);

        try {
            $body = $this->sanitizer->sanitize($rawBody, $sender);
        } catch (DomainException $e) {
            $this->activityLogger->log('messaging.rejected_send', $sender, $thread, [
                'reason' => $e->getMessage(),
            ], $ip, $userAgent);
            throw $e;
        }

        if ($sender->isStudent()) {
            $this->enforceStudentDailyLimit($sender);
        }

        return DB::transaction(function () use ($thread, $sender, $body, $source, $ip, $userAgent): Message {
            $locked = MessageThread::query()->whereKey($thread->id)->lockForUpdate()->firstOrFail();

            $targetUser = $sender->isStudent() ? null : $locked->creator;
            $shouldEmail = $targetUser !== null && $targetUser->id !== $sender->id;

            $message = Message::query()->create([
                'thread_id' => $locked->id,
                'sender_id' => $sender->id,
                'sender_role' => $sender->role->value,
                'body' => $body,
                'is_system' => false,
                'email_status' => $shouldEmail ? MessageEmailStatus::Queued : MessageEmailStatus::NotApplicable,
                'source' => $source,
            ]);

            if ($sender->isStudent()) {
                $this->notifyRegistrarsInApp($message);
            } elseif ($shouldEmail) {
                $rec = MessageRecipient::query()->create([
                    'message_id' => $message->id,
                    'user_id' => $targetUser->id,
                    'recipient_email' => $targetUser->email,
                    'delivery' => 'both',
                    'dedupe_key' => "msg:{$message->id}:user:{$targetUser->id}",
                ]);
                SendMessageEmailJob::dispatch($rec->id)->onQueue('notifications-high')->afterCommit();
            }

            $locked->update([
                'status' => $sender->isStudent() ? MessageThreadStatus::Open : MessageThreadStatus::Answered,
                'last_message_at' => now(),
                'closed_at' => null,
            ]);

            $this->activityLogger->log('messaging.replied', $sender, $locked, [
                'source' => $source->value,
                'recipient_count' => $shouldEmail ? 1 : 0,
            ], $ip, $userAgent);

            return $message;
        });
    }

    public function markThreadRead(MessageThread $thread, User $user): void
    {
        MessageRecipient::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->whereHas('message', fn ($q) => $q->where('thread_id', $thread->id))
            ->update(['read_at' => now()]);
    }

    public function closeThread(MessageThread $thread, User $actor): void
    {
        $thread->update([
            'status' => MessageThreadStatus::Closed,
            'closed_at' => now(),
        ]);
        $this->activityLogger->log('messaging.thread_closed', $actor, $thread);
    }

    public function reopenThread(MessageThread $thread, User $actor): void
    {
        $thread->update([
            'status' => MessageThreadStatus::Open,
            'closed_at' => null,
        ]);
        $this->activityLogger->log('messaging.thread_reopened', $actor, $thread);
    }

    public function assignThread(MessageThread $thread, ?User $assignee, User $actor): void
    {
        $thread->update(['assigned_to' => $assignee?->id]);
        $this->activityLogger->log('messaging.thread_assigned', $actor, $thread, [
            'assigned_to' => $assignee?->id,
        ]);
    }

    public function softHideMessage(Message $message, User $admin, string $reason): void
    {
        if (trim($reason) === '') {
            throw new DomainException('A reason is required to hide a message.');
        }

        $message->update([
            'hidden_at' => now(),
            'hidden_by' => $admin->id,
            'hidden_reason' => trim($reason),
        ]);

        $this->activityLogger->log('messaging.message_hidden', $admin, $message->thread, [
            'message_id' => $message->id,
            'reason' => trim($reason),
        ]);
    }

    public function assertAllowedDomain(string $email): void
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Enter a valid email address.');
        }

        $allowedRaw = (string) (Setting::getValue('mail.allowed_domains', ['value' => 'cvsu.edu.ph'])['value'] ?? 'cvsu.edu.ph');
        $allowed = array_filter(array_map('trim', explode(',', strtolower($allowedRaw))));
        $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));

        if (! in_array($domain, $allowed, true)) {
            throw new DomainException('Recipient email must belong to an allowed university domain ('.$allowedRaw.').');
        }
    }

    private function ensureMessagingEnabled(): void
    {
        $enabled = (bool) (Setting::getValue('messaging.enabled', ['value' => true])['value'] ?? true);
        if (! $enabled) {
            throw new DomainException('Messaging is currently disabled.');
        }
    }

    private function ensureActiveApproved(User $user): void
    {
        if (! $user->is_active || $user->approval_status !== ApprovalStatus::Approved) {
            throw new DomainException('Pending or deactivated accounts cannot send or receive messages.');
        }
    }

    private function enforceStudentLimits(User $student): void
    {
        $this->enforceStudentDailyLimit($student);

        $maxOpen = (int) (Setting::getValue('messaging.student_thread_limit_open', ['value' => 3])['value'] ?? 3);
        $openCount = MessageThread::query()
            ->where('created_by', $student->id)
            ->where('kind', MessageThreadKind::Direct->value)
            ->where('status', '!=', MessageThreadStatus::Closed->value)
            ->count();

        if ($openCount >= $maxOpen) {
            throw new DomainException("You already have {$maxOpen} open threads. Wait for an existing thread to close before starting another.");
        }
    }

    private function enforceStudentDailyLimit(User $student): void
    {
        $dailyLimit = (int) (Setting::getValue('messaging.student_daily_limit', ['value' => 5])['value'] ?? 5);
        $sentToday = Message::query()
            ->where('sender_id', $student->id)
            ->whereDate('created_at', now()->toDateString())
            ->count();

        if ($sentToday >= $dailyLimit) {
            throw new DomainException("Daily message limit ({$dailyLimit}) reached. Please try again tomorrow.");
        }
    }

    private function notifyRegistrarsInApp(Message $message): void
    {
        $registrarIds = User::query()
            ->where('role', UserRole::Registrar->value)
            ->where('is_active', true)
            ->where('approval_status', ApprovalStatus::Approved->value)
            ->pluck('id');

        foreach ($registrarIds as $regId) {
            MessageRecipient::query()->firstOrCreate(
                ['dedupe_key' => "msg:{$message->id}:reg:{$regId}"],
                [
                    'message_id' => $message->id,
                    'user_id' => $regId,
                    'delivery' => 'in_app',
                ],
            );
        }
    }
}
