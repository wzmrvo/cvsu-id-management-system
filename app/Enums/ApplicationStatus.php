<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case NeedsCorrection = 'needs_correction';
    case Approved = 'approved';
    case Scheduled = 'scheduled';
    case Claimed = 'claimed';
    case Missed = 'missed';
    case Rejected = 'rejected';
}
