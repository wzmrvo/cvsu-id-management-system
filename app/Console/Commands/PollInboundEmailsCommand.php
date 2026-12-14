<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\Messaging\Inbound\InboundMailHandler;
use Illuminate\Console\Command;

class PollInboundEmailsCommand extends Command
{
    protected $signature = 'messaging:poll-inbound';

    protected $description = 'Poll inbound email replies when messaging.inbound_enabled is true';

    public function handle(InboundMailHandler $handler): int
    {
        $enabled = (bool) (Setting::getValue('messaging.inbound_enabled', ['value' => false])['value'] ?? false);
        if (! $enabled) {
            $this->error('Inbound email polling is disabled (messaging.inbound_enabled is false).');

            return self::FAILURE;
        }

        $count = $handler->poll();
        $this->info("Processed {$count} inbound message(s).");

        return self::SUCCESS;
    }
}
