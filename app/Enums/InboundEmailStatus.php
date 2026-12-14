<?php

namespace App\Enums;

enum InboundEmailStatus: string
{
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Quarantined = 'quarantined';
}
