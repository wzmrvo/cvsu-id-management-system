<?php

namespace App\Services;

use App\Enums\PrintJobStatus;
use App\Models\Application;
use App\Models\EnrollmentRecord;
use App\Models\PrintJob;
use App\Models\Setting;
use App\Models\StudentAccountSetting;
use App\Services\Records\RecordsImportService;
use Illuminate\Support\Carbon;

class EligibilityService
{
    public function __construct(private readonly RecordsImportService $importService) {}

    /**
     * Evaluate ID issuance eligibility for a student number / application.
     *
     * @return array{
     *   status: 'eligible'|'warn'|'blocked',
     *   reasons: list<string>,
     *   info: list<string>,
     *   setting: ?StudentAccountSetting,
     *   record: ?EnrollmentRecord,
     *   freshness: array{lastImportAt: ?Carbon, isStale: bool, staleDays: int}
     * }
     */
    public function check(?string $studentNumber, ?Application $application = null): array
    {
        $reasons = [];
        $info = [];
        $blocked = false;
        $warn = false;

        $setting = $studentNumber !== null && $studentNumber !== ''
            ? StudentAccountSetting::query()->with('user')->where('student_number', $studentNumber)->first()
            : null;

        $record = $studentNumber !== null && $studentNumber !== ''
            ? EnrollmentRecord::query()->where('student_number', $studentNumber)->first()
            : null;

        if ($setting !== null) {
            if ($setting->academic_status->blocksIdIssuance()) {
                $blocked = true;
                $reasons[] = "Academic status is {$setting->academic_status->label()} (not eligible for ID printing).";
            }

            if ($setting->user !== null && ! $setting->user->is_active) {
                $blocked = true;
                $reasons[] = 'Portal account is deactivated.';
            }

            if ($setting->identity_flag !== null) {
                $warn = true;
                $reasons[] = "Identity flag present: {$setting->identity_flag}.";
            }

            if ($setting->student_type_code === 'irregular' && $setting->type_confirmed_at === null) {
                $blocked = true;
                $reasons[] = 'Irregular student classification must be confirmed by the Registrar before printing.';
            } elseif ($setting->student_type_code === 'irregular' || $setting->student_type_code === null) {
                $info[] = 'Student classification is '.($setting->student_type_code ?? 'unset').' (verify manually).';
            }
            if ($setting->irregular_reason_code === 'not_sure') {
                $info[] = 'Student selected "Not sure" as irregular reason.';
            }
        }

        if ($application !== null && $record !== null) {
            if (
                mb_strtolower(trim($application->last_name)) !== mb_strtolower(trim($record->last_name))
                || mb_strtolower(trim($application->first_name)) !== mb_strtolower(trim($record->first_name))
                || mb_strtolower(trim($application->program)) !== mb_strtolower(trim($record->program))
            ) {
                $warn = true;
                $reasons[] = 'Official enrollment record changed since this application was submitted.';
            }
        }

        if ($application !== null) {
            $printedCount = PrintJob::query()
                ->where('application_id', $application->id)
                ->where('status', PrintJobStatus::Printed->value)
                ->count();

            $maxReprints = (int) (Setting::getValue('printing.max_reprints_per_student', ['value' => 1])['value'] ?? 1);
            if ($printedCount > $maxReprints) {
                $blocked = true;
                $reasons[] = "Maximum reprint limit ({$maxReprints}) exceeded.";
            } elseif ($printedCount > 0) {
                $warn = true;
                $reasons[] = 'An ID card has already been printed for this application (reprint requires reason).';
            }
        }

        $freshness = $this->importService->freshnessInfo();
        if ($freshness['isStale']) {
            $warn = true;
            $reasons[] = "Official enrollment records are older than {$freshness['staleDays']} days (or not yet imported).";
        }

        $status = $blocked ? 'blocked' : ($warn ? 'warn' : 'eligible');

        return [
            'status' => $status,
            'reasons' => $reasons,
            'info' => $info,
            'setting' => $setting,
            'record' => $record,
            'freshness' => $freshness,
        ];
    }
}
