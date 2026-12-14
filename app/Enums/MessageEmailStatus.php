<?php

namespace App\Enums;

enum MessageEmailStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Failed = 'failed';
    case NotApplicable = 'not_applicable';
}
