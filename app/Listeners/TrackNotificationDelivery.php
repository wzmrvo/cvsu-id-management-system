<?php

namespace App\Listeners;

use App\Models\NotificationLog;
use App\Notifications\ApplicationStatusNotification;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Str;

class TrackNotificationDelivery
{
    public function __construct(private readonly NotificationDispatcher $dispatcher) {}

    public function handleSent(NotificationSent $event): void
    {
        if (! $event->notification instanceof ApplicationStatusNotification) {
            return;
        }

        if ($event->channel !== 'mail') {
            return;
        }

        $log = NotificationLog::query()->find($event->notification->logId);
        if ($log === null) {
            return;
        }

        $log->update([
            'status' => 'sent',
            'attempts' => $log->attempts + 1,
            'last_attempt_at' => now(),
            'sent_at' => now(),
            'error' => null,
        ]);

        $this->dispatcher->incrementDailySendCount();
    }

    public function handleFailed(NotificationFailed $event): void
    {
        if (! $event->notification instanceof ApplicationStatusNotification) {
            return;
        }

        if ($event->channel !== 'mail') {
            return;
        }

        $log = NotificationLog::query()->find($event->notification->logId);
        if ($log === null) {
            return;
        }

        $rawMessage = (string) ($event->data['exception']?->getMessage() ?? 'Notification failed.');
        $sanitized = Str::limit(preg_replace('/\s+/', ' ', strip_tags($rawMessage)) ?: 'Notification failed.', 240);

        $log->update([
            'status' => 'failed',
            'attempts' => $log->attempts + 1,
            'last_attempt_at' => now(),
            'error' => $sanitized,
        ]);
    }
}
