<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\ClaimScheduleStatus;
use App\Models\Application;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\Setting;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AcademicTermService
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    /**
     * @return array{year: string, semester: string}
     */
    public function current(): array
    {
        $year = (string) (Setting::getValue('academic.current_year', ['value' => '2026-2027'])['value']
            ?? Setting::getValue('academic_year', ['label' => '2026-2027'])['label']
            ?? '2026-2027');
        $semester = (string) (Setting::getValue('academic.current_semester', ['value' => '1st'])['value'] ?? '1st');

        return ['year' => $year, 'semester' => $semester];
    }

    public function validateTerm(string $year, string $semester): void
    {
        if (preg_match('/^(\d{4})-(\d{4})$/', trim($year), $m) !== 1 || ((int) $m[2] !== (int) $m[1] + 1)) {
            throw new DomainException('Academic year must be in YYYY-YYYY format where the second year is the first plus one (e.g. 2026-2027).');
        }

        if (! in_array($semester, ['1st', '2nd', 'Midyear'], true)) {
            throw new DomainException('Semester must be 1st, 2nd, or Midyear.');
        }
    }

    public function isBackward(string $newYear, string $newSemester): bool
    {
        $cur = $this->current();
        $order = ['1st' => 1, '2nd' => 2, 'Midyear' => 3];

        $newStart = (int) substr($newYear, 0, 4);
        $curStart = (int) substr($cur['year'], 0, 4);

        if ($newStart < $curStart) {
            return true;
        }

        return $newStart === $curStart && ($order[$newSemester] ?? 1) < ($order[$cur['semester']] ?? 1);
    }

    /**
     * @return array{isSame: bool, isBackward: bool, openApplications: int, openSlots: int, activeSchedules: int}
     */
    public function preview(string $newYear, string $newSemester): array
    {
        $this->validateTerm($newYear, $newSemester);
        $cur = $this->current();
        $isSame = $cur['year'] === $newYear && $cur['semester'] === $newSemester;

        return [
            'isSame' => $isSame,
            'isBackward' => $this->isBackward($newYear, $newSemester),
            'openApplications' => Application::query()
                ->where('academic_year', $cur['year'])
                ->where('semester', $cur['semester'])
                ->whereIn('status', [
                    ApplicationStatus::Draft->value,
                    ApplicationStatus::Submitted->value,
                    ApplicationStatus::NeedsCorrection->value,
                    ApplicationStatus::Approved->value,
                ])
                ->count(),
            'openSlots' => ClaimingSlot::query()
                ->where('academic_year', $cur['year'])
                ->where('semester', $cur['semester'])
                ->where('is_open', true)
                ->count(),
            'activeSchedules' => ClaimSchedule::query()
                ->whereHas('application', fn ($q) => $q->where('academic_year', $cur['year'])->where('semester', $cur['semester']))
                ->whereIn('status', [ClaimScheduleStatus::ProvisionalHold->value, ClaimScheduleStatus::Scheduled->value])
                ->count(),
        ];
    }

    public function apply(
        string $newYear,
        string $newSemester,
        User $actor,
        string $reason,
        bool $closeOldOpenSlots = false,
        ?string $typedConfirm = null,
    ): bool {
        $preview = $this->preview($newYear, $newSemester);
        if ($preview['isSame']) {
            return false;
        }

        if ($preview['isBackward'] && strtoupper(trim((string) $typedConfirm)) !== 'CONFIRM') {
            throw new DomainException('Moving to an earlier academic term requires typing CONFIRM.');
        }

        $cur = $this->current();

        DB::transaction(function () use ($cur, $newYear, $newSemester, $closeOldOpenSlots, $actor, $reason, $preview): void {
            if ($closeOldOpenSlots) {
                ClaimingSlot::query()
                    ->where('academic_year', $cur['year'])
                    ->where('semester', $cur['semester'])
                    ->where('is_open', true)
                    ->where('booked_count', 0)
                    ->update(['is_open' => false, 'blocked_reason' => 'Closed on academic term rollover']);
            }

            Setting::query()->updateOrCreate(['key' => 'academic.previous_year'], ['value' => ['value' => $cur['year']]]);
            Setting::query()->updateOrCreate(['key' => 'academic.previous_semester'], ['value' => ['value' => $cur['semester']]]);
            Setting::query()->updateOrCreate(['key' => 'academic.current_year'], ['value' => ['value' => $newYear]]);
            Setting::query()->updateOrCreate(['key' => 'academic.current_semester'], ['value' => ['value' => $newSemester]]);
            Setting::query()->updateOrCreate(['key' => 'academic_year'], ['value' => ['label' => $newYear]]);
            Setting::query()->updateOrCreate(['key' => 'academic.last_changed_at'], ['value' => ['value' => now()->toIso8601String()]]);

            $this->activityLogger->log('academic.term_changed', $actor, null, [
                'old_year' => $cur['year'],
                'old_semester' => $cur['semester'],
                'new_year' => $newYear,
                'new_semester' => $newSemester,
                'reason' => $reason,
                'open_applications' => $preview['openApplications'],
            ]);
        });

        return true;
    }

    public function undo(User $actor): void
    {
        $prevYear = Setting::getValue('academic.previous_year', ['value' => null])['value'] ?? null;
        $prevSem = Setting::getValue('academic.previous_semester', ['value' => null])['value'] ?? null;
        $changedAt = Setting::getValue('academic.last_changed_at', ['value' => null])['value'] ?? null;

        if ($prevYear === null || $prevSem === null || $changedAt === null) {
            throw new DomainException('No previous academic term change is available to undo.');
        }

        $windowHours = (int) (Setting::getValue('academic.undo_window_hours', ['value' => 24])['value'] ?? 24);
        if (Carbon::parse($changedAt)->lt(now()->subHours($windowHours))) {
            throw new DomainException("The {$windowHours}-hour undo window has expired.");
        }

        $cur = $this->current();
        $hasNewTermApps = Application::query()
            ->where('academic_year', $cur['year'])
            ->where('semester', $cur['semester'])
            ->exists();

        if ($hasNewTermApps) {
            throw new DomainException('Cannot undo because applications have already been created in the current term.');
        }

        DB::transaction(function () use ($prevYear, $prevSem, $cur, $actor): void {
            Setting::query()->updateOrCreate(['key' => 'academic.current_year'], ['value' => ['value' => $prevYear]]);
            Setting::query()->updateOrCreate(['key' => 'academic.current_semester'], ['value' => ['value' => $prevSem]]);
            Setting::query()->updateOrCreate(['key' => 'academic_year'], ['value' => ['label' => $prevYear]]);
            Setting::query()->updateOrCreate(['key' => 'academic.previous_year'], ['value' => ['value' => null]]);
            Setting::query()->updateOrCreate(['key' => 'academic.previous_semester'], ['value' => ['value' => null]]);
            Setting::query()->updateOrCreate(['key' => 'academic.last_changed_at'], ['value' => ['value' => null]]);

            $this->activityLogger->log('academic.term_undone', $actor, null, [
                'reverted_from' => "{$cur['year']} ({$cur['semester']})",
                'reverted_to' => "{$prevYear} ({$prevSem})",
            ]);
        });
    }
}
