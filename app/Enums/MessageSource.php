<?php

namespace App\Enums;

enum MessageSource: string
{
    case Web = 'web';
    case InboundEmail = 'inbound_email';
}
