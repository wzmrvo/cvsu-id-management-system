<?php

namespace App\Enums;

enum ClaimScheduleStatus: string
{
    case ProvisionalHold = 'provisional_hold';
    case Scheduled = 'scheduled';
    case Claimed = 'claimed';
    case Missed = 'missed';
    case Revoked = 'revoked';
    case Cancelled = 'cancelled';
    case Released = 'released';
}
