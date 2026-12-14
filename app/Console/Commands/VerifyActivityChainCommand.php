<?php

namespace App\Console\Commands;

use App\Services\ActivityLogger;
use Illuminate\Console\Command;

class VerifyActivityChainCommand extends Command
{
    protected $signature = 'activity:verify-chain';

    protected $description = 'Verify the cryptographic hash chain integrity of activity_logs';

    public function handle(ActivityLogger $logger): int
    {
        if ($logger->verifyChain()) {
            $this->info('Activity log hash chain verified: VALID.');

            return self::SUCCESS;
        }

        $this->error('Activity log hash chain integrity check FAILED.');

        return self::FAILURE;
    }
}
