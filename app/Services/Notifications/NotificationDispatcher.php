<?php

namespace App\Services\Notifications;

use App\Models\Application;
use App\Models\NotificationLog;
use App\Models\User;
use App\Notifications\ApplicationStatusNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class NotificationDispatcher
{
    public function __construct(private readonly MailConfigGuard $guard) {}

    /**
     * Dispatch a deduplicated in-app + email notification.
     *
     * @param  array<string, mixed>  $context
     */
    public function dispatch(
        User $recipient,
        string $eventKey,
        string $dedupeSuffix,
        ?Application $application = null,
        array $context = [],
        bool $highPriority = false,
    ): bool {
        if (! $this->guard->isEventEnabled($eventKey)) {
            return false;
        }

        $scope = $application !== null ? "app:{$application->id}" : "user:{$recipient->id}";
        $dedupeKey = "{$scope}:{$eventKey}:{$dedupeSuffix}";

        $shouldSendMail = $this->canSendMailTo($recipient);

        try {
            $log = DB::transaction(function () use ($recipient, $application, $eventKey, $dedupeKey, $shouldSendMail): NotificationLog {
                return NotificationLog::query()->create([
                    'user_id' => $recipient->id,
                    'application_id' => $application?->id,
                    'channel' => $shouldSendMail ? 'mail+database' : 'database',
                    'template' => $eventKey,
                    'dedupe_key' => $dedupeKey,
                    'status' => $shouldSendMail ? 'queued' : 'in_app_only',
                    'attempts' => 0,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        $notification = new ApplicationStatusNotification(
            logId: $log->id,
            eventKey: $eventKey,
            applicationId: $application?->id,
            context: $this->sanitizeContext($context),
            highPriority: $highPriority,
            sendMail: $shouldSendMail,
        );

        $recipient->notify($notification);

        return true;
    }

    public function canSendMailTo(User $recipient): bool
    {
        if ($recipient->email_bounced_at !== null) {
            return false;
        }

        return (bool) filter_var($recipient->email, FILTER_VALIDATE_EMAIL);
    }

    public function incrementDailySendCount(): int
    {
        $key = 'mail_daily_sent:'.now()->toDateString();
        if (! Cache::has($key)) {
            Cache::put($key, 0, now()->endOfDay());
        }

        return (int) Cache::increment($key);
    }

    public function currentDailySendCount(): int
    {
        return (int) Cache::get('mail_daily_sent:'.now()->toDateString(), 0);
    }

    /**
     * Keep only safe, non-sensitive display metadata in notification payloads.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function sanitizeContext(array $context): array
    {
        $allowedKeys = [
            'reference_no',
            'slot_date',
            'slot_time',
            'slot_label',
            'location',
            'remarks',
            'deadline',
            'action_path',
            'reschedule_limit',
        ];

        return array_intersect_key($context, array_flip($allowedKeys));
    }
}
