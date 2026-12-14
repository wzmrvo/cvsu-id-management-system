<?php

namespace App\Listeners;

use App\Events\ApplicationStatusChanged;
use App\Services\Notifications\NotificationDispatcher;

class SendApplicationStatusNotification
{
    public function __construct(private readonly NotificationDispatcher $dispatcher) {}

    public function handle(ApplicationStatusChanged $event): void
    {
        $application = $event->application->loadMissing('user');
        if ($application->user === null) {
            return;
        }

        $this->dispatcher->dispatch(
            recipient: $application->user,
            eventKey: $event->eventKey,
            dedupeSuffix: $event->dedupeSuffix,
            application: $application,
            context: $event->context,
            highPriority: $event->highPriority,
        );
    }
}
