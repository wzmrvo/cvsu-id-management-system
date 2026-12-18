<?php

namespace App\Services;

use App\Enums\ClaimScheduleStatus;
use App\Events\ApplicationStatusChanged;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ClaimingCalendarService
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    /**
     * Human-readable label for a claiming calendar availability mode.
     */
    public function modeLabel(string $mode): string
    {
        return match ($mode) {
            'all_day' => 'All Day Open',
            'am_only' => 'AM Only',
            'pm_only' => 'PM Only',
            'custom' => 'Custom Time Window',
            default => 'Unavailable / Closed',
        };
    }

    /**
     * Update slot availability across one or more dates inside a single transaction.
     *
     * @param  array<int, string>  $slotDates
     * @param  array<string, mixed>  $data
     */
    public function updateDates(array $slotDates, string $mode, User $actor, array $data = []): int
    {
        $normalized = array_values(array_unique(array_filter(array_map(
            static fn (mixed $date): string => trim((string) $date),
            $slotDates,
        ))));
        sort($normalized);

        if ($normalized === []) {
            return 0;
        }

        DB::transaction(function () use ($normalized, $mode, $actor, $data): void {
            foreach ($normalized as $slotDate) {
                $this->updateDate($slotDate, $mode, $actor, $data);
            }
        });

        return count($normalized);
    }

    /**
     * Update slot availability for a specific date (all_day, am_only, pm_only, custom, unavailable).
     *
     * @param  array<string, mixed>  $data
     */
    public function updateDate(string $slotDate, string $mode, User $actor, array $data = []): void
    {
        $capacityCfg = Setting::getValue('slot_capacity', ['am_limit' => 60, 'pm_limit' => 60]);
        $amCap = (int) ($capacityCfg['am_limit'] ?? 60);
        $pmCap = (int) ($capacityCfg['pm_limit'] ?? 60);
        $reason = trim((string) ($data['blocked_reason'] ?? '')) ?: 'Unavailable / Closed';

        DB::transaction(function () use ($slotDate, $mode, $actor, $data, $amCap, $pmCap, $reason): void {
            if ($mode === 'custom') {
                ClaimingSlot::query()->where('slot_date', $slotDate)->update([
                    'is_open' => false,
                    'blocked_reason' => 'Custom schedule active',
                ]);

                ClaimingSlot::query()->updateOrCreate(
                    [
                        'slot_date' => $slotDate,
                        'starts_at' => $data['custom_starts_at'].':00',
                        'ends_at' => $data['custom_ends_at'].':00',
                    ],
                    [
                        'academic_year' => app(AcademicTermService::class)->current()['year'],
                        'semester' => app(AcademicTermService::class)->current()['semester'],
                        'label' => trim((string) ($data['custom_label'] ?? 'Custom')) ?: 'Custom',
                        'capacity' => (int) ($data['custom_capacity'] ?? 60),
                        'is_open' => true,
                        'blocked_reason' => null,
                        'created_by' => $actor->id,
                    ],
                );
            } else {
                // Close or remove any custom slots on this date when switching to standard modes
                ClaimingSlot::query()
                    ->where('slot_date', $slotDate)
                    ->whereNotIn('starts_at', ['08:00:00', '13:00:00'])
                    ->where('booked_count', 0)
                    ->whereDoesntHave('schedules')
                    ->delete();

                ClaimingSlot::query()
                    ->where('slot_date', $slotDate)
                    ->whereNotIn('starts_at', ['08:00:00', '13:00:00'])
                    ->update(['is_open' => false, 'blocked_reason' => 'Replaced by standard schedule']);

                $amOpen = in_array($mode, ['all_day', 'am_only'], true);
                $pmOpen = in_array($mode, ['all_day', 'pm_only'], true);

                ClaimingSlot::query()->updateOrCreate(
                    ['slot_date' => $slotDate, 'starts_at' => '08:00:00', 'ends_at' => '12:00:00'],
                    [
                        'label' => 'AM',
                        'capacity' => $amCap,
                        'is_open' => $amOpen,
                        'blocked_reason' => $amOpen ? null : $reason,
                        'created_by' => $actor->id,
                    ],
                );

                ClaimingSlot::query()->updateOrCreate(
                    ['slot_date' => $slotDate, 'starts_at' => '13:00:00', 'ends_at' => '17:00:00'],
                    [
                        'label' => 'PM',
                        'capacity' => $pmCap,
                        'is_open' => $pmOpen,
                        'blocked_reason' => $pmOpen ? null : $reason,
                        'created_by' => $actor->id,
                    ],
                );
            }

            $this->activityLogger->log('claiming_calendar.date_updated', $actor, null, [
                'slot_date' => $slotDate,
                'mode' => $mode,
                'reason' => $mode === 'all_day' ? null : $reason,
            ]);

            if ($mode === 'unavailable') {
                $affectedSchedules = ClaimSchedule::query()
                    ->where('status', ClaimScheduleStatus::Scheduled)
                    ->whereHas('claimingSlot', fn ($q) => $q->where('slot_date', $slotDate))
                    ->with('application')
                    ->get();

                foreach ($affectedSchedules as $affected) {
                    if ($affected->application !== null) {
                        ApplicationStatusChanged::dispatch(
                            $affected->application,
                            'claiming_slot_cancelled',
                            'd'.$slotDate.'-s'.$affected->id,
                            [
                                'slot_date' => $slotDate,
                                'action_path' => '/student/schedule',
                            ],
                            true,
                        );
                    }
                }
            }
        });
    }
}
