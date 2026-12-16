<?php

namespace App\Services\Printing;

use App\Enums\ApplicationStatus;
use App\Enums\PrintJobDriver;
use App\Enums\PrintJobStatus;
use App\Events\ApplicationStatusChanged;
use App\Models\Application;
use App\Models\CardTemplate;
use App\Models\PrintJob;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\EligibilityService;
use DomainException;
use Illuminate\Support\Facades\DB;

class PrintJobService
{
    public function __construct(
        private readonly CardRenderer $renderer,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function createJob(
        Application $application,
        User $staff,
        PrintJobDriver $driver = PrintJobDriver::Browser,
        ?string $reprintReason = null,
        bool $eligibilityChecklistConfirmed = true,
        ?string $overrideReason = null,
    ): PrintJob {
        if ($application->status !== ApplicationStatus::Scheduled) {
            throw new DomainException('Printing is only allowed for applications with an active scheduled claim.');
        }

        $claim = $application->claim;
        if ($claim === null || ! $claim->info_check_passed || $claim->signature_document_id === null) {
            throw new DomainException('Second verification and desk signature must be confirmed before printing.');
        }

        $requireChecklist = (bool) (Setting::getValue('printing.require_eligibility_checklist', ['enabled' => true])['enabled'] ?? true);
        if ($requireChecklist && ! $eligibilityChecklistConfirmed) {
            throw new DomainException('Please complete the pre-print eligibility checklist before creating a print job.');
        }

        $eligibility = app(EligibilityService::class)->check($application->student_number, $application);
        if ($eligibility['status'] === 'blocked' && trim((string) $overrideReason) === '') {
            throw new DomainException('Printing blocked: '.implode(' ', $eligibility['reasons']));
        }

        if ($overrideReason !== null && trim($overrideReason) !== '') {
            $this->activityLogger->log('print_job.eligibility_override', $staff, $application, [
                'reason' => $overrideReason,
                'eligibility_status' => $eligibility['status'],
            ]);
        }

        $template = CardTemplate::query()->where('is_active', true)->latest('version')->first();
        if ($template === null) {
            throw new DomainException('No active card template is configured.');
        }

        $existingCount = $application->printJobs()->count();
        if ($existingCount > 0) {
            if (trim((string) $reprintReason) === '') {
                throw new DomainException('Reprinting requires a logged reason.');
            }
            $reprintSetting = Setting::getValue('reprint_limit', ['value' => 2]);
            $maxReprints = (int) ($reprintSetting['value'] ?? 2);
            if ($existingCount > $maxReprints) {
                throw new DomainException('Maximum reprint limit reached for this application.');
            }
        }

        $rendered = $this->renderer->renderToPrivatePdf($application, $template);

        return DB::transaction(function () use ($application, $claim, $template, $staff, $driver, $reprintReason, $rendered): PrintJob {

            $job = PrintJob::query()->create([
                'application_id' => $application->id,
                'claim_id' => $claim->id,
                'card_template_id' => $template->id,
                'template_version' => $template->version,
                'requested_by' => $staff->id,
                'driver' => $driver,
                'printer_name' => (string) env('PRINTER_NAME', 'HID FARGO HDP6600'),
                'status' => PrintJobStatus::Queued,
                'file_path' => $rendered['path'],
                'file_sha256' => $rendered['sha256'],
                'reprint_reason' => $reprintReason,
            ]);

            $claim->update(['print_job_id' => $job->id]);

            $driverInstance = $this->resolveDriver($driver);
            $job = $driverInstance->submit($job);

            $this->activityLogger->log('print_job.created', $staff, $application, [
                'print_job_id' => $job->id,
                'driver' => $driver->value,
                'template_version' => $template->version,
                'reprint_reason' => $reprintReason,
            ]);

            return $job;
        });
    }

    public function markPrinted(PrintJob $job, User $staff): PrintJob
    {
        $job->update([
            'status' => PrintJobStatus::Printed,
            'printed_at' => now(),
        ]);

        $this->activityLogger->log('print_job.printed', $staff, $job->application, [
            'print_job_id' => $job->id,
        ]);

        ApplicationStatusChanged::dispatch(
            $job->application,
            'id_ready',
            'p'.$job->id,
            ['action_path' => '/student/schedule'],
            false,
        );

        return $job->fresh();
    }

    public function markSpoiled(PrintJob $job, User $staff, string $reason): PrintJob
    {
        if (trim($reason) === '') {
            throw new DomainException('A spoiled card requires a logged reason.');
        }

        $job->update([
            'status' => PrintJobStatus::Spoiled,
            'spoiled_reason' => $reason,
        ]);

        $this->activityLogger->log('print_job.spoiled', $staff, $job->application, [
            'print_job_id' => $job->id,
            'reason' => $reason,
        ]);

        return $job->fresh();
    }

    private function resolveDriver(PrintJobDriver $driver): PrintDriver
    {
        return match ($driver) {
            PrintJobDriver::Agent => app(AgentPrintDriver::class),
            PrintJobDriver::Pdf => app(FakePrintDriver::class),
            default => app()->bound(PrintDriver::class) ? app(PrintDriver::class) : app(BrowserPrintDriver::class),
        };
    }
}
