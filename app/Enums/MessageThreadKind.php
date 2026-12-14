<?php

namespace App\Enums;

enum MessageThreadKind: string
{
    case Direct = 'direct';
    case Announcement = 'announcement';
}
