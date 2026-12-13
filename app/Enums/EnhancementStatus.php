<?php

namespace App\Enums;

enum EnhancementStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';
    case RejectedByPolicy = 'rejected_by_policy';
}
