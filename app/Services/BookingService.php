<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\ClaimScheduleStatus;
use App\Events\ApplicationStatusChanged;
use App\Models\Application;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\Setting;
use App\Models\User;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(
        private readonly ApplicationStateMachine $stateMachine,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Promote a provisional slot hold to a confirmed schedule and issue a unique reference number upon approval.
     */
    public function promoteProvisionalHold(Application $application, User $actor): ClaimSchedule
    {
        return DB::transaction(function () use ($application, $actor): ClaimSchedule {
            /** @var ClaimSchedule|null $schedule */
            $schedule = ClaimSchedule::query()
                ->where('application_id', $application->id)
                ->where('active_key', $application->id)
                ->lockForUpdate()
                ->first();

            if ($schedule === null) {
                throw new DomainException('No provisional claiming hold found for this application.');
            }

            if ($schedule->status === ClaimScheduleStatus::Scheduled && $schedule->reference_no !== null) {
                return $schedule;
            }

            $schedule = $this->assignUniqueReference($schedule);
            $schedule->status = ClaimScheduleStatus::Scheduled;
            $schedule->issued_at = now();
            $schedule->save();

            $this->stateMachine->transition($application, ApplicationStatus::Scheduled, $actor, [
                'reference_no' => $schedule->reference_no,
                'slot_id' => $schedule->claiming_slot_id,
            ]);

            $schedule->loadMissing('claimingSlot');
            ApplicationStatusChanged::dispatch(
                $application,
                'claiming_slot_confirmed',
                's'.$schedule->id,
                [
                    'reference_no' => $schedule->reference_no,
                    'slot_date' => $schedule->claimingSlot?->slot_date,
                    'slot_time' => $schedule->claimingSlot
                        ? substr((string) $schedule->claimingSlot->starts_at, 0, 5).' - '.substr((string) $schedule->claimingSlot->ends_at, 0, 5)
                        : null,
                    'slot_label' => $schedule->claimingSlot?->label,
                    'action_path' => '/student/schedule',
                ],
                true,
            );

            return $schedule;
        });
    }

    /**
     * Release a provisional hold (e.g., on rejection or missed correction deadline).
     */
    public function releaseProvisionalHold(Application $application, string $reason, ?User $actor = null): void
    {
        DB::transaction(function () use ($application, $reason, $actor): void {
            /** @var ClaimSchedule|null $schedule */
            $schedule = ClaimSchedule::query()
                ->where('application_id', $application->id)
                ->where('active_key', $application->id)
                ->lockForUpdate()
                ->first();

            if ($schedule === null) {
                return;
            }

            /** @var ClaimingSlot $slot */
            $slot = ClaimingSlot::query()->whereKey($schedule->claiming_slot_id)->lockForUpdate()->first();
            if ($slot !== null && $slot->booked_count > 0) {
                $slot->decrement('booked_count');
            }

            $schedule->update([
                'status' => ClaimScheduleStatus::Released,
                'active_key' => null,
                'revoked_at' => now(),
                'revoked_reason' => $reason,
            ]);

            $this->activityLogger->log('schedule.released', $actor, $application, [
                'schedule_id' => $schedule->id,
                'reason' => $reason,
            ]);
        });
    }

    /**
     * Reschedule a scheduled or missed claiming appointment within the reschedule_limit (or via registrar override).
     */
    public function reschedule(
        Application $application,
        int $newSlotId,
        User $actor,
        bool $registrarOverride = false,
        ?string $overrideReason = null,
        ?string $studentReason = null,
    ): ClaimSchedule {
        $canRescheduleStatus = in_array($application->status, [ApplicationStatus::Missed, ApplicationStatus::Scheduled], true);
        if (! $canRescheduleStatus && ! $registrarOverride) {
            throw new DomainException('Only scheduled or missed appointments can be rescheduled.');
        }

        if ($registrarOverride && trim((string) $overrideReason) === '') {
            throw new DomainException('Registrar override requires a logged reason.');
        }

        $limitSetting = Setting::getValue('reschedule_limit', ['value' => 1]);
        $maxReschedules = (int) ($limitSetting['value'] ?? 1);

        $priorCount = ClaimSchedule::query()->where('application_id', $application->id)->count();
        if (! $registrarOverride && $priorCount > $maxReschedules) {
            throw new DomainException('Reschedule limit reached.');
        }

        return DB::transaction(function () use ($application, $newSlotId, $actor, $registrarOverride, $overrideReason, $studentReason, $priorCount): ClaimSchedule {
            /** @var ClaimingSlot $newSlot */
            $newSlot = ClaimingSlot::query()->whereKey($newSlotId)->lockForUpdate()->firstOrFail();

            $minDate = now()->addDays(2)->toDateString();
            if ($newSlot->slot_date < $minDate) {
                throw new DomainException('New claiming date must be at least 1 full day ahead and not in the past.');
            }

            if (! $newSlot->is_open || $newSlot->booked_count >= $newSlot->capacity) {
                throw new DomainException('Selected claiming slot is full or unavailable.');
            }

            $previous = ClaimSchedule::query()
                ->where('application_id', $application->id)
                ->whereNotNull('active_key')
                ->lockForUpdate()
                ->first();

            if ($previous !== null) {
                if ($previous->status === ClaimScheduleStatus::Scheduled) {
                    $oldSlot = ClaimingSlot::query()->whereKey($previous->claiming_slot_id)->lockForUpdate()->first();
                    if ($oldSlot !== null && $oldSlot->booked_count > 0) {
                        $oldSlot->decrement('booked_count');
                    }
                }

                $previous->update([
                    'status' => ClaimScheduleStatus::Revoked,
                    'active_key' => null,
                    'revoked_at' => now(),
                    'revoked_reason' => $registrarOverride
                        ? "Override: {$overrideReason}"
                        : ($studentReason ? "Rescheduled: {$studentReason}" : 'Rescheduled by student'),
                ]);
            }

            $newSlot->increment('booked_count');

            $newSchedule = ClaimSchedule::query()->create([
                'application_id' => $application->id,
                'claiming_slot_id' => $newSlot->id,
                'status' => ClaimScheduleStatus::Scheduled,
                'attempt_no' => $priorCount + 1,
                'previous_schedule_id' => $previous?->id,
                'active_key' => $application->id,
                'held_at' => now(),
                'issued_at' => now(),
            ]);

            $newSchedule = $this->assignUniqueReference($newSchedule);
            $newSchedule->save();

            if ($application->status !== ApplicationStatus::Scheduled) {
                $this->stateMachine->transition($application, ApplicationStatus::Scheduled, $actor, [
                    'reference_no' => $newSchedule->reference_no,
                    'reschedule' => true,
                    'override' => $registrarOverride,
                    'override_reason' => $overrideReason,
                ]);
            } else {
                $this->activityLogger->log('schedule.rescheduled', $actor, $application, [
                    'reference_no' => $newSchedule->reference_no,
                    'reason' => $studentReason,
                ]);
            }

            $newSchedule->loadMissing('claimingSlot');
            ApplicationStatusChanged::dispatch(
                $application,
                'claiming_slot_rescheduled',
                's'.$newSchedule->id,
                [
                    'reference_no' => $newSchedule->reference_no,
                    'slot_date' => $newSchedule->claimingSlot?->slot_date,
                    'slot_time' => $newSchedule->claimingSlot
                        ? substr((string) $newSchedule->claimingSlot->starts_at, 0, 5).' - '.substr((string) $newSchedule->claimingSlot->ends_at, 0, 5)
                        : null,
                    'slot_label' => $newSchedule->claimingSlot?->label,
                    'action_path' => '/student/schedule',
                ],
                false,
            );

            return $newSchedule;
        });
    }

    private function assignUniqueReference(ClaimSchedule $schedule): ClaimSchedule
    {
        $schedule->loadMissing('claimingSlot');
        $datePart = str_replace('-', '', substr($schedule->claimingSlot->slot_date, 2, 8));
        $prefix = "CVSU-{$datePart}-";

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $seq = ClaimSchedule::query()
                ->where('reference_no', 'like', $prefix.'%')
                ->count() + 1 + $attempt;

            $candidate = $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

            try {
                $schedule->reference_no = $candidate;
                $schedule->save();

                return $schedule;
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new DomainException('Unable to allocate a unique claiming reference number.');
    }
}
