<?php

namespace App\Enums;

enum PrintJobStatus: string
{
    case Queued = 'queued';
    case Leased = 'leased';
    case Sent = 'sent';
    case Printed = 'printed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Spoiled = 'spoiled';
}
