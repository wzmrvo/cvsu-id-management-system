<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\ClaimScheduleStatus;
use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Enums\PrintJobStatus;
use App\Enums\SecondVerificationStatus;
use App\Events\ApplicationStatusChanged;
use App\Models\Claim;
use App\Models\ClaimSchedule;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ClaimingService
{
    public function __construct(
        private readonly ApplicationStateMachine $stateMachine,
        private readonly DocumentStore $documentStore,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Read-only lookup by claiming reference number. Never mutates status.
     *
     * @return array{valid: bool, code: string, message: string, schedule: ?ClaimSchedule}
     */
    public function lookupByReference(string $referenceNo): array
    {
        $normalized = strtoupper(trim($referenceNo));
        if ($normalized === '') {
            return ['valid' => false, 'code' => 'empty', 'message' => 'Enter a claiming reference number.', 'schedule' => null];
        }

        $schedule = ClaimSchedule::query()
            ->where('reference_no', $normalized)
            ->with(['application', 'claimingSlot'])
            ->first();

        if ($schedule === null) {
            return ['valid' => false, 'code' => 'not_found', 'message' => 'Claiming reference not found.', 'schedule' => null];
        }

        if ($schedule->status === ClaimScheduleStatus::Claimed || $schedule->application->status === ApplicationStatus::Claimed) {
            return ['valid' => false, 'code' => 'already_claimed', 'message' => 'This ID has already been claimed; reference is invalid.', 'schedule' => $schedule];
        }

        if ($schedule->status !== ClaimScheduleStatus::Scheduled || $schedule->active_key === null) {
            return ['valid' => false, 'code' => 'revoked', 'message' => 'This claiming reference is revoked or no longer active.', 'schedule' => $schedule];
        }

        $today = now()->toDateString();
        if ($schedule->claimingSlot->slot_date !== $today) {
            return [
                'valid' => true,
                'code' => 'not_today',
                'message' => "Active schedule, but scheduled for {$schedule->claimingSlot->slot_date} (not today).",
                'schedule' => $schedule,
            ];
        }

        return ['valid' => true, 'code' => 'active_today', 'message' => 'Active schedule for today. Ready for second verification.', 'schedule' => $schedule];
    }

    public function recordSecondVerification(
        ClaimSchedule $schedule,
        User $staff,
        SecondVerificationStatus $photoStatus,
        bool $infoCheckPassed,
        ?UploadedFile $facePhoto = null,
        ?string $enhancedPhotoData = null,
    ): Claim {
        if ($schedule->status !== ClaimScheduleStatus::Scheduled || $schedule->active_key === null) {
            throw new DomainException('Claiming schedule is not active.');
        }

        if ($photoStatus === SecondVerificationStatus::PhotoInvalid && $facePhoto === null && empty($enhancedPhotoData)) {
            throw new DomainException('A face-to-face photo must be uploaded when replacing the submitted photo.');
        }

        return DB::transaction(function () use ($schedule, $staff, $photoStatus, $infoCheckPassed, $facePhoto, $enhancedPhotoData): Claim {
            $faceDocId = null;
            if ($photoStatus === SecondVerificationStatus::PhotoInvalid) {
                if (! empty($enhancedPhotoData)) {
                    $faceDoc = $this->documentStore->storeDataUrl(
                        $schedule->application,
                        DocumentType::PhotoFaceToFace,
                        $enhancedPhotoData,
                        'face-to-face-photo.png',
                        $staff,
                    );
                    $faceDocId = $faceDoc->id;
                } elseif ($facePhoto !== null) {
                    $faceDoc = $this->documentStore->storeUpload(
                        $schedule->application,
                        DocumentType::PhotoFaceToFace,
                        $facePhoto,
                        $staff,
                    );
                    $faceDocId = $faceDoc->id;
                }
            }

            $existingClaim = Claim::query()->where('application_id', $schedule->application_id)->first();
            $applicationSignatureId = $schedule->application
                ->documents()
                ->where('state', DocumentState::Active)
                ->where('type', DocumentType::Signature)
                ->latest('id')
                ->value('id');

            $claim = Claim::query()->updateOrCreate(
                ['application_id' => $schedule->application_id],
                [
                    'claim_schedule_id' => $schedule->id,
                    'second_verification' => $photoStatus,
                    'info_check_passed' => $infoCheckPassed,
                    'verified_by' => $staff->id,
                    'verified_at' => now(),
                    'face_document_id' => $faceDocId ?? $existingClaim?->face_document_id,
                    'signature_document_id' => $existingClaim?->signature_document_id ?? $applicationSignatureId,
                ],
            );

            $this->activityLogger->log('claim.second_verification', $staff, $schedule->application, [
                'photo_status' => $photoStatus->value,
                'info_check_passed' => $infoCheckPassed,
                'face_captured' => $faceDocId !== null,
            ]);

            return $claim;
        });
    }

    public function captureSignature(Claim $claim, User $staff, string $dataUrl): Claim
    {
        if (! $claim->info_check_passed) {
            throw new DomainException('Second verification must pass before capturing desk signature.');
        }

        $doc = $this->documentStore->storeDataUrl(
            $claim->application,
            DocumentType::Signature,
            $dataUrl,
            'desk-signature.png',
            $staff,
        );

        $claim->update([
            'signature_document_id' => $doc->id,
            'signature_attempts' => $claim->signature_attempts + 1,
        ]);

        $this->activityLogger->log('claim.signature_captured', $staff, $claim->application, [
            'attempts' => $claim->signature_attempts,
        ]);

        return $claim->fresh();
    }

    public function markMissed(ClaimSchedule $schedule, User $staff): void
    {
        if ($schedule->status !== ClaimScheduleStatus::Scheduled) {
            throw new DomainException('Only scheduled appointments can be marked as missed.');
        }

        DB::transaction(function () use ($schedule, $staff): void {
            $schedule->update([
                'status' => ClaimScheduleStatus::Missed,
                'active_key' => null,
                'revoked_at' => now(),
                'revoked_reason' => 'No-show on claiming day',
            ]);

            $this->stateMachine->transition($schedule->application, ApplicationStatus::Missed, $staff, [
                'schedule_id' => $schedule->id,
            ]);

            ApplicationStatusChanged::dispatch(
                $schedule->application,
                'claiming_slot_missed',
                's'.$schedule->id,
                ['action_path' => '/student/schedule'],
                true,
            );
        });
    }

    public function markClaimed(
        Claim $claim,
        User $staff,
        bool $adminOverride = false,
        ?string $overrideReason = null,
    ): Claim {
        if ($claim->signature_document_id === null || ! $claim->info_check_passed) {
            throw new DomainException('Second verification and desk signature are required before marking as claimed.');
        }

        $hasPrintedJob = $claim->application->printJobs()
            ->where('status', PrintJobStatus::Printed->value)
            ->exists();

        if (! $hasPrintedJob && ! $adminOverride) {
            throw new DomainException('Card must reach printed status before marking as claimed.');
        }

        if ($adminOverride && trim((string) $overrideReason) === '') {
            throw new DomainException('Admin override requires a logged reason.');
        }

        return DB::transaction(function () use ($claim, $staff, $adminOverride, $overrideReason): Claim {
            $claim->update([
                'claimed_at' => now(),
                'claimed_by' => $staff->id,
            ]);

            $claim->schedule->update([
                'status' => ClaimScheduleStatus::Claimed,
                'active_key' => null,
            ]);

            $this->stateMachine->transition($claim->application, ApplicationStatus::Claimed, $staff, [
                'override' => $adminOverride,
                'override_reason' => $overrideReason,
            ]);

            ApplicationStatusChanged::dispatch(
                $claim->application,
                'id_claimed',
                'c'.$claim->id,
                [
                    'slot_date' => now()->format('M j, Y'),
                    'action_path' => '/student/status',
                ],
                false,
            );

            return $claim->fresh();
        });
    }
}
