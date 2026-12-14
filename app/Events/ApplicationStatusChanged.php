<?php

namespace App\Events;

use App\Models\Application;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ApplicationStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public Application $application,
        public string $eventKey,
        public string $dedupeSuffix,
        public array $context = [],
        public bool $highPriority = false,
    ) {}
}
