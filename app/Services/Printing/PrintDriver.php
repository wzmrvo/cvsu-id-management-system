<?php

namespace App\Services\Printing;

use App\Models\PrintJob;

interface PrintDriver
{
    public function submit(PrintJob $job): PrintJob;

    public function status(PrintJob $job): string;
}
