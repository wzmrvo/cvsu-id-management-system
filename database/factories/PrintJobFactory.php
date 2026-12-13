<?php

namespace Database\Factories;

use App\Enums\PrintJobDriver;
use App\Enums\PrintJobStatus;
use App\Models\Application;
use App\Models\CardTemplate;
use App\Models\PrintJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrintJob>
 */
class PrintJobFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'card_template_id' => CardTemplate::factory(),
            'template_version' => 1,
            'requested_by' => User::factory()->registrar(),
            'driver' => PrintJobDriver::Browser,
            'printer_name' => 'HID FARGO HDP6600',
            'status' => PrintJobStatus::Queued,
            'attempts' => 0,
        ];
    }
}
