<?php

namespace App\Services\Messaging\Inbound;

interface InboundMailHandler
{
    /**
     * Fetch new inbound messages when enabled. Returns count of processed messages.
     */
    public function poll(): int;
}
