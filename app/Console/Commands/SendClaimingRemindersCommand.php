<?php

namespace App\Console\Commands;

use App\Enums\ClaimScheduleStatus;
use App\Events\ApplicationStatusChanged;
use App\Models\ClaimSchedule;
use App\Services\Notifications\MailConfigGuard;
use Illuminate\Console\Command;

class SendClaimingRemindersCommand extends Command
{
    protected $signature = 'notifications:send-reminders';

    protected $description = 'Send claiming reminder notifications ahead of scheduled claiming dates';

    public function handle(MailConfigGuard $guard): int
    {
        if (! $guard->isEventEnabled('claiming_reminder')) {
            $this->info('Claiming reminders are disabled in settings.');

            return self::SUCCESS;
        }

        $targetDate = now()->addDays($guard->reminderLeadDays())->toDateString();

        $schedules = ClaimSchedule::query()
            ->where('status', ClaimScheduleStatus::Scheduled)
            ->whereHas('claimingSlot', fn ($q) => $q->where('slot_date', $targetDate))
            ->with(['application.user', 'claimingSlot'])
            ->get();

        $dispatched = 0;
        foreach ($schedules as $schedule) {
            if ($schedule->application === null || $schedule->application->user === null) {
                continue;
            }

            ApplicationStatusChanged::dispatch(
                $schedule->application,
                'claiming_reminder',
                'rem-'.$targetDate.'-s'.$schedule->id,
                [
                    'reference_no' => $schedule->reference_no,
                    'slot_date' => $schedule->claimingSlot?->slot_date,
                    'slot_time' => $schedule->claimingSlot
                        ? substr((string) $schedule->claimingSlot->starts_at, 0, 5).' - '.substr((string) $schedule->claimingSlot->ends_at, 0, 5)
                        : null,
                    'slot_label' => $schedule->claimingSlot?->label,
                    'action_path' => '/student/schedule',
                ],
                false,
            );
            $dispatched++;
        }

        $this->info("Dispatched {$dispatched} claiming reminder(s) for {$targetDate}.");

        return self::SUCCESS;
    }
}
