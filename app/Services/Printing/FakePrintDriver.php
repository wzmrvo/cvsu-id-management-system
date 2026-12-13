<?php

namespace App\Services\Printing;

use App\Enums\PrintJobStatus;
use App\Models\PrintJob;

class FakePrintDriver implements PrintDriver
{
    public function submit(PrintJob $job): PrintJob
    {
        $job->update([
            'status' => PrintJobStatus::Printed,
            'sent_at' => now(),
            'printed_at' => now(),
            'attempts' => $job->attempts + 1,
        ]);

        return $job->fresh();
    }

    public function status(PrintJob $job): string
    {
        return $job->status->value;
    }
}
