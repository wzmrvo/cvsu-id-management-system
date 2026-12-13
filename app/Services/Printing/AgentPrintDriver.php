<?php

namespace App\Services\Printing;

use App\Enums\PrintJobStatus;
use App\Models\PrintJob;

class AgentPrintDriver implements PrintDriver
{
    public function submit(PrintJob $job): PrintJob
    {
        $job->update([
            'status' => PrintJobStatus::Queued,
        ]);

        return $job->fresh();
    }

    public function status(PrintJob $job): string
    {
        return $job->status->value;
    }
}
