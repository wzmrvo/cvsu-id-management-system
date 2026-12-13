<?php

namespace App\Enums;

enum ReviewDecision: string
{
    case Approved = 'approved';
    case NeedsCorrection = 'needs_correction';
    case Rejected = 'rejected';
}
