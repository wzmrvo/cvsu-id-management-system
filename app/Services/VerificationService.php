<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\ReviewDecision;
use App\Events\ApplicationStatusChanged;
use App\Models\Application;
use App\Models\User;
use App\Models\VerificationReview;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class VerificationService
{
    public function __construct(
        private readonly ApplicationStateMachine $stateMachine,
        private readonly BookingService $bookingService,
        private readonly ApplicationMismatchService $mismatchService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Record a first-verification decision under an exclusive per-application lock.
     *
     * @param  array<string, bool>  $checklist
     */
    public function decide(
        Application $application,
        User $reviewer,
        ReviewDecision $decision,
        ?string $remarks = null,
        array $checklist = [],
        bool $eligibilityOverrideConfirmed = false,
        ?string $overrideReason = null,
    ): Application {
        if (in_array($decision, [ReviewDecision::NeedsCorrection, ReviewDecision::Rejected], true) && trim((string) $remarks) === '') {
            throw new DomainException('Remarks are required when requesting corrections or rejecting an application.');
        }

        if ($decision === ReviewDecision::Approved) {
            $eligibility = app(EligibilityService::class)->check($application->student_number, $application);
            if ($eligibility['status'] === 'blocked' && (! $eligibilityOverrideConfirmed || trim((string) $overrideReason) === '')) {
                throw new DomainException('Cannot approve an ineligible student without clearing their academic status or providing an override reason.');
            }
            if ($eligibility['status'] === 'blocked' && $eligibilityOverrideConfirmed) {
                $this->activityLogger->log('verification.eligibility_override', $reviewer, $application, [
                    'reason' => $overrideReason,
                ]);
            }
        }

        $lock = Cache::lock("review:{$application->id}", 30);
        if (! $lock->get()) {
            throw new DomainException('Another staff member is currently reviewing this application.');
        }

        try {
            return DB::transaction(function () use ($application, $reviewer, $decision, $remarks, $checklist): Application {
                /** @var Application $locked */
                $locked = Application::query()->whereKey($application->getKey())->lockForUpdate()->firstOrFail();

                if ($locked->status !== ApplicationStatus::Submitted) {
                    throw new DomainException('Application is not in submitted status for review.');
                }

                $mismatches = $this->mismatchService->detectMismatches($locked);
                $locked->update(['mismatch_flags' => $mismatches]);

                VerificationReview::query()->create([
                    'application_id' => $locked->id,
                    'reviewer_id' => $reviewer->id,
                    'round' => $locked->correction_round + 1,
                    'decision' => $decision,
                    'remarks' => $remarks,
                    'checklist' => $checklist,
                    'decided_at' => now(),
                ]);

                if ($decision === ReviewDecision::Approved) {
                    $approved = $this->stateMachine->transition($locked, ApplicationStatus::Approved, $reviewer);
                    ApplicationStatusChanged::dispatch(
                        $approved,
                        'application_approved',
                        'r'.$approved->correction_round,
                        ['action_path' => '/student/schedule'],
                        true,
                    );

                    if ($approved->activeSchedule()->exists()) {
                        $this->bookingService->promoteProvisionalHold($approved, $reviewer);
                    }

                    return $approved->fresh();
                }

                if ($decision === ReviewDecision::NeedsCorrection) {
                    $locked->update(['correction_deadline_at' => now()->addDays(3)]);
                    $updated = $this->stateMachine->transition($locked, ApplicationStatus::NeedsCorrection, $reviewer, [
                        'remarks' => $remarks,
                    ]);
                    ApplicationStatusChanged::dispatch(
                        $updated,
                        'application_needs_correction',
                        'r'.$updated->correction_round,
                        [
                            'remarks' => $remarks,
                            'deadline' => $updated->correction_deadline_at?->format('M j, Y · g:i A'),
                            'action_path' => '/student/status',
                        ],
                        true,
                    );

                    return $updated;
                }

                $rejected = $this->stateMachine->transition($locked, ApplicationStatus::Rejected, $reviewer, [
                    'remarks' => $remarks,
                ]);
                $this->bookingService->releaseProvisionalHold($rejected, 'Application rejected', $reviewer);
                ApplicationStatusChanged::dispatch(
                    $rejected,
                    'application_rejected',
                    'r'.$rejected->correction_round,
                    [
                        'remarks' => $remarks,
                        'action_path' => '/student/status',
                    ],
                    false,
                );

                return $rejected;
            });
        } finally {
            $lock->release();
        }
    }

    /**
     * Allow Registrar/ID Personnel to correct student details on the spot during review.
     *
     * @param  array<string, string>  $fields
     */
    public function spotEdit(Application $application, User $staff, array $fields): Application
    {
        $allowed = array_intersect_key($fields, array_flip([
            'last_name',
            'first_name',
            'middle_name',
            'program',
            'sex',
            'blood_type',
            'province',
            'city_municipality',
            'barangay',
            'street_address',
            'guardian_name',
            'guardian_contact',
        ]));

        $application->fill($allowed);
        $application->spot_edited_by = $staff->id;
        $application->spot_edited_at = now();
        $application->save();

        $this->activityLogger->log('application.spot_edited', $staff, $application, [
            'updated_fields' => array_keys($allowed),
        ]);

        return $application->fresh();
    }
}
