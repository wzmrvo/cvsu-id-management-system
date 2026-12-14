<?php

namespace App\Services\Messaging\Inbound;

class NullInboundHandler implements InboundMailHandler
{
    public function poll(): int
    {
        return 0;
    }
}
