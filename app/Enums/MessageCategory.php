<?php

namespace App\Enums;

enum MessageCategory: string
{
    case Application = 'application';
    case Schedule = 'schedule';
    case Photo = 'photo';
    case LostId = 'lost_id';
    case Account = 'account';
    case Announcement = 'announcement';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Application => 'ID Application',
            self::Schedule => 'Claiming Schedule',
            self::Photo => '1x1 Photo / Signature',
            self::LostId => 'Lost ID Replacement',
            self::Account => 'Account & Sign-in',
            self::Announcement => 'Announcement',
            self::Other => 'Other Inquiry',
        };
    }
}
