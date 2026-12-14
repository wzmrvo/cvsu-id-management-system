<?php

namespace App\Services\Messaging;

use App\Enums\AnnouncementStatus;
use App\Enums\MessageCategory;
use App\Enums\MessageEmailStatus;
use App\Enums\MessageSource;
use App\Enums\MessageThreadKind;
use App\Enums\MessageThreadStatus;
use App\Jobs\SendMessageEmailJob;
use App\Models\Announcement;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\MessageThread;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use DomainException;
use Illuminate\Support\Facades\DB;

class AnnouncementService
{
    public function __construct(
        private readonly MessageSanitizer $sanitizer,
        private readonly RecipientResolver $resolver,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $filter
     */
    public function createDraft(
        User $author,
        string $rawSubject,
        string $rawBody,
        array $filter,
        bool $containsNoPersonalData = false,
    ): Announcement {
        $subject = $this->sanitizer->sanitizeSubject($rawSubject);
        $body = $this->sanitizer->sanitize($rawBody, $author);
        $preview = $this->resolver->preview($filter);

        return DB::transaction(function () use ($author, $subject, $body, $filter, $preview, $containsNoPersonalData): Announcement {
            $thread = MessageThread::query()->create([
                'subject' => $subject,
                'category' => MessageCategory::Announcement,
                'kind' => MessageThreadKind::Announcement,
                'created_by' => $author->id,
                'status' => MessageThreadStatus::Open,
                'last_message_at' => now(),
            ]);

            $message = Message::query()->create([
                'thread_id' => $thread->id,
                'sender_id' => $author->id,
                'sender_role' => $author->role->value,
                'body' => $body,
                'is_system' => false,
                'email_status' => MessageEmailStatus::Queued,
                'source' => MessageSource::Web,
            ]);

            return Announcement::query()->create([
                'message_id' => $message->id,
                'audience_filter' => $filter,
                'recipient_count_at_send' => $preview['count'],
                'contains_no_personal_data' => $containsNoPersonalData,
                'status' => AnnouncementStatus::Draft,
            ]);
        });
    }

    public function confirmAndQueue(
        Announcement $announcement,
        User $actor,
        bool $containsNoPersonalData,
        ?string $confirmWord = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Announcement {
        if ($announcement->status !== AnnouncementStatus::Draft) {
            throw new DomainException('Announcement has already been confirmed or cancelled.');
        }

        $threshold = (int) (Setting::getValue('messaging.announcement_confirm_threshold', ['value' => 50])['value'] ?? 50);
        $preview = $this->resolver->preview($announcement->audience_filter ?? []);

        if ($preview['count'] === 0) {
            throw new DomainException('No active recipients matched the selected filter.');
        }

        if ($preview['count'] > $threshold && strtoupper(trim((string) $confirmWord)) !== 'SEND') {
            throw new DomainException("Large announcement ({$preview['count']} recipients) requires typing SEND to confirm.");
        }

        $announcement->update([
            'recipient_count_at_send' => $preview['count'],
            'confirmed_by' => $actor->id,
            'confirmed_at' => now(),
            'contains_no_personal_data' => $containsNoPersonalData,
            'status' => AnnouncementStatus::Queued,
        ]);

        $queuedCount = 0;
        $this->resolver->stream($announcement->audience_filter ?? [], 200)->each(
            function (User $recipient) use ($announcement, &$queuedCount): void {
                $shouldEmail = $this->resolver->canReceiveOptionalAnnouncementEmail($recipient);
                $dedupeKey = "ann:{$announcement->id}:msg:{$announcement->message_id}:user:{$recipient->id}";

                $rec = MessageRecipient::query()->firstOrCreate(
                    ['dedupe_key' => $dedupeKey],
                    [
                        'message_id' => $announcement->message_id,
                        'user_id' => $recipient->id,
                        'recipient_email' => $recipient->email,
                        'delivery' => $shouldEmail ? 'both' : 'in_app',
                    ],
                );

                if ($shouldEmail && $rec->wasRecentlyCreated) {
                    SendMessageEmailJob::dispatch($rec->id)->onQueue('notifications-low')->afterCommit();
                }

                $queuedCount++;
            }
        );

        $announcement->update([
            'sent_count' => $queuedCount,
            'status' => AnnouncementStatus::Sent,
        ]);

        $this->activityLogger->log('messaging.announcement_sent', $actor, $announcement, [
            'recipient_count' => $queuedCount,
            'contains_no_personal_data' => $containsNoPersonalData,
        ], $ip, $userAgent);

        return $announcement->fresh();
    }

    public function cancel(Announcement $announcement, User $actor): void
    {
        if (! in_array($announcement->status, [AnnouncementStatus::Draft, AnnouncementStatus::Queued], true)) {
            throw new DomainException('Only draft or queued announcements can be cancelled.');
        }

        $announcement->update(['status' => AnnouncementStatus::Cancelled]);
        $this->activityLogger->log('messaging.announcement_cancelled', $actor, $announcement);
    }
}
