<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class ApplicationStateMachine
{
    /**
     * Allowed state transitions mapped from current status value.
     *
     * @var array<string, list<ApplicationStatus>>
     */
    private const array TRANSITIONS = [
        ApplicationStatus::Draft->value => [
            ApplicationStatus::Submitted,
        ],
        ApplicationStatus::Submitted->value => [
            ApplicationStatus::NeedsCorrection,
            ApplicationStatus::Rejected,
            ApplicationStatus::Approved,
        ],
        ApplicationStatus::NeedsCorrection->value => [
            ApplicationStatus::Submitted,
            ApplicationStatus::Rejected,
        ],
        ApplicationStatus::Approved->value => [
            ApplicationStatus::Scheduled,
        ],
        ApplicationStatus::Scheduled->value => [
            ApplicationStatus::Claimed,
            ApplicationStatus::Missed,
        ],
        ApplicationStatus::Missed->value => [
            ApplicationStatus::Scheduled,
        ],
        ApplicationStatus::Rejected->value => [],
        ApplicationStatus::Claimed->value => [],
    ];

    public function __construct(private readonly ActivityLogger $activityLogger) {}

    /**
     * Transition an application to a new status inside a database transaction.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function transition(
        Application $application,
        ApplicationStatus $to,
        ?User $actor = null,
        array $metadata = [],
    ): Application {
        return DB::transaction(function () use ($application, $to, $actor, $metadata): Application {
            /** @var Application $locked */
            $locked = Application::query()->whereKey($application->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $this->canTransition($from, $to)) {
                throw new DomainException(sprintf(
                    'Illegal application status transition from [%s] to [%s].',
                    $from->value,
                    $to->value,
                ));
            }

            $locked->status = $to;

            if ($to === ApplicationStatus::Submitted && $locked->submitted_at === null) {
                $locked->submitted_at = now();
            }

            $locked->save();

            $this->activityLogger->log(
                action: 'application.status.'.$to->value,
                actor: $actor,
                subject: $locked,
                metadata: array_merge([
                    'from' => $from->value,
                    'to' => $to->value,
                ], $metadata),
            );

            return $locked;
        });
    }

    public function canTransition(ApplicationStatus $from, ApplicationStatus $to): bool
    {
        $allowed = self::TRANSITIONS[$from->value] ?? [];

        return in_array($to, $allowed, true);
    }
}
