<?php

namespace App\Enums;

enum DataSubjectRequestStatus: string
{
    case Received = 'received';
    case InReview = 'in_review';
    case Completed = 'completed';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::InReview => 'In Review',
            self::Completed => 'Completed',
            self::Declined => 'Declined',
        };
    }
}
