<?php

namespace App\Listeners;

use App\Events\StaffAccountReviewed;
use App\Services\Notifications\NotificationDispatcher;

class SendStaffAccountReviewedNotification
{
    public function __construct(private readonly NotificationDispatcher $dispatcher) {}

    public function handle(StaffAccountReviewed $event): void
    {
        $eventKey = $event->approved ? 'staff_account_approved' : 'staff_account_rejected';
        $suffix = $event->approved ? 'approved' : 'rejected';

        $this->dispatcher->dispatch(
            recipient: $event->staffUser,
            eventKey: $eventKey,
            dedupeSuffix: $suffix,
            application: null,
            context: ['action_path' => '/sign-in'],
            highPriority: true,
        );
    }
}
