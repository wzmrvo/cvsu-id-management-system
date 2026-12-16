<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\ApplicationType;
use App\Enums\ClaimScheduleStatus;
use App\Enums\ConsentPurpose;
use App\Enums\DocumentState;
use App\Enums\DocumentType;
use App\Events\ApplicationStatusChanged;
use App\Models\Application;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\DataManagementRun;
use App\Models\EnrollmentRecord;
use App\Models\Setting;
use App\Models\User;
use App\Services\DataManagement\FileTrashService;
use App\Services\Legal\ConsentService;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApplicationSubmissionService
{
    public function __construct(
        private readonly ApplicationStateMachine $stateMachine,
        private readonly DocumentStore $documentStore,
        private readonly PhotoQualityChecker $photoChecker,
        private readonly ConsentService $consentService,
    ) {}

    /**
     * Create and submit a student ID application with a provisional claiming slot hold.
     *
     * @param  array<string, mixed>  $data
     * @param  array{photo: UploadedFile, signature_file?: ?UploadedFile, signature_data?: ?string, affidavit?: ?UploadedFile, cor?: ?UploadedFile}  $files
     */
    public function submit(User $student, array $data, array $files): Application
    {
        $photoCheck = $this->photoChecker->inspect(
            $files['photo'],
            allowNonSquare: ! empty($files['enhanced_photo_data']),
        );
        if (! $photoCheck['ok']) {
            throw new DomainException(implode(' ', $photoCheck['errors']));
        }

        $eligibility = app(EligibilityService::class)->check($data['student_number'] ?? $student->student_number);
        $allowUnenrolled = (bool) (Setting::getValue('eligibility.allow_unenrolled_applications', ['enabled' => false])['enabled'] ?? false);
        if ($eligibility['status'] === 'blocked' && ! $allowUnenrolled) {
            throw new DomainException('Application blocked: '.implode(' ', $eligibility['reasons']).' Please contact the ID Office.');
        }

        return DB::transaction(function () use ($student, $data, $files, $photoCheck): Application {
            /** @var ClaimingSlot $slot */
            $slot = ClaimingSlot::query()->whereKey((int) $data['claiming_slot_id'])->lockForUpdate()->firstOrFail();

            $minDate = now()->addDays(2)->toDateString();
            if ($slot->slot_date < $minDate) {
                throw new DomainException('Selected claiming date violates the 1-day lead-time rule or is in the past.');
            }

            if (! $slot->is_open || $slot->booked_count >= $slot->capacity) {
                throw new DomainException('Selected claiming slot is full or unavailable.');
            }

            $enrollment = EnrollmentRecord::query()
                ->where('student_number', $data['student_number'])
                ->first();

            $type = ApplicationType::from($data['type']);
            $term = app(AcademicTermService::class)->current();

            $application = Application::query()->create([
                'user_id' => $student->id,
                'student_number' => $data['student_number'],
                'type' => $type,
                'status' => ApplicationStatus::Draft,
                'enrollment_record_id' => $enrollment?->id,
                'cashier_or_number' => $type === ApplicationType::Replacement ? ($data['cashier_or_number'] ?? null) : null,
                'last_name' => $data['last_name'],
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'program' => $data['program'],
                'academic_year' => $term['year'],
                'semester' => $term['semester'],
                'year_level' => $data['year_level'] ?? $enrollment?->year_level,
                'sex' => $data['sex'],
                'blood_type' => $data['blood_type'],
                'province' => $data['province'],
                'city_municipality' => $data['city_municipality'],
                'barangay' => $data['barangay'],
                'street_address' => $data['street_address'],
                'guardian_name' => $data['guardian_name'],
                'guardian_contact' => $data['guardian_contact'],
            ]);

            $photoDoc = $this->documentStore->storeUpload($application, DocumentType::PhotoSubmitted, $files['photo'], $student);

            if (! empty($files['enhanced_photo_data'])) {
                $this->documentStore->storeDataUrl(
                    $application,
                    DocumentType::PhotoEnhanced,
                    $files['enhanced_photo_data'],
                    'ai_enhanced_photo.png',
                    $student,
                    $photoDoc,
                );
            }

            if (! empty($files['signature_file'])) {
                $this->documentStore->storeUpload($application, DocumentType::Signature, $files['signature_file'], $student);
            } elseif (! empty($files['signature_data'])) {
                $this->documentStore->storeDataUrl($application, DocumentType::Signature, $files['signature_data'], 'drawn-signature.png', $student);
            }

            if ($type === ApplicationType::Replacement && ! empty($files['affidavit'])) {
                $this->documentStore->storeUpload($application, DocumentType::AffidavitOfLoss, $files['affidavit'], $student);
            }

            if (! empty($files['cor'])) {
                $this->documentStore->storeUpload($application, DocumentType::CertificateOfRegistration, $files['cor'], $student);
            }

            $slot->increment('booked_count');

            ClaimSchedule::query()->create([
                'application_id' => $application->id,
                'claiming_slot_id' => $slot->id,
                'reference_no' => null,
                'status' => ClaimScheduleStatus::ProvisionalHold,
                'attempt_no' => 1,
                'active_key' => $application->id,
                'held_at' => now(),
            ]);

            $submitted = $this->stateMachine->transition($application, ApplicationStatus::Submitted, $student, [
                'type' => $type->value,
                'photo_warnings' => $photoCheck['warnings'],
            ]);

            $this->recordSubmissionConsents($student, $submitted, $data);

            try {
                ApplicationStatusChanged::dispatch(
                    $submitted,
                    'application_submitted',
                    'r'.$submitted->correction_round,
                    ['action_path' => '/student/status'],
                    false,
                );
            } catch (\Throwable $e) {
                report($e);
            }

            return $submitted;
        });
    }

    /**
     * Resubmit only the flagged items on an application in needs_correction status.
     *
     * @param  array{photo?: ?UploadedFile, signature_file?: ?UploadedFile, signature_data?: ?string, affidavit?: ?UploadedFile}  $files
     */
    public function resubmitCorrection(Application $application, User $student, array $files): Application
    {
        if ($application->status !== ApplicationStatus::NeedsCorrection) {
            throw new DomainException('Application is not awaiting corrections.');
        }

        $latestReview = $application->reviews()
            ->where('decision', 'needs_correction')
            ->latest('id')
            ->first();
        $flagged = array_values((array) ($latestReview?->checklist['flagged_items'] ?? []));

        if ($flagged !== []) {
            $hasUnflagged = (! empty($files['photo']) && ! in_array('photo', $flagged, true))
                || ((! empty($files['signature_file']) || ! empty($files['signature_data'])) && ! in_array('signature', $flagged, true))
                || (! empty($files['affidavit']) && ! in_array('affidavit', $flagged, true))
                || ((! empty($files['guardian_name']) || ! empty($files['guardian_contact'])) && ! in_array('guardian', $flagged, true))
                || ((! empty($files['street_address']) || ! empty($files['barangay']) || ! empty($files['city_municipality']) || ! empty($files['province'])) && ! in_array('address', $flagged, true))
                || (! empty($files['blood_type']) && ! in_array('blood_type', $flagged, true));

            if ($hasUnflagged) {
                throw new DomainException('You can only edit the items flagged by the registrar.');
            }
        }

        if (! empty($files['photo'])) {
            $photoCheck = $this->photoChecker->inspect(
                $files['photo'],
                allowNonSquare: ! empty($files['enhanced_photo_data']),
            );
            if (! $photoCheck['ok']) {
                throw new DomainException(implode(' ', $photoCheck['errors']));
            }
        }

        return DB::transaction(function () use ($application, $student, $files): Application {
            if (! empty($files['photo'])) {
                $application->documents()
                    ->where('type', DocumentType::PhotoEnhanced->value)
                    ->where('state', DocumentState::Active->value)
                    ->update(['state' => DocumentState::Superseded->value]);

                $photoDoc = $this->documentStore->storeUpload($application, DocumentType::PhotoSubmitted, $files['photo'], $student);

                if (! empty($files['enhanced_photo_data'])) {
                    $this->documentStore->storeDataUrl(
                        $application,
                        DocumentType::PhotoEnhanced,
                        $files['enhanced_photo_data'],
                        'ai_enhanced_photo.png',
                        $student,
                        $photoDoc,
                    );
                }
            }
            if (! empty($files['signature_file'])) {
                $this->documentStore->storeUpload($application, DocumentType::Signature, $files['signature_file'], $student);
            } elseif (! empty($files['signature_data'])) {
                $this->documentStore->storeDataUrl($application, DocumentType::Signature, $files['signature_data'], 'drawn-signature.png', $student);
            }
            if (! empty($files['affidavit'])) {
                $this->documentStore->storeUpload($application, DocumentType::AffidavitOfLoss, $files['affidavit'], $student);
            }

            $updates = [];
            foreach (['guardian_name', 'guardian_contact', 'street_address', 'barangay', 'city_municipality', 'province', 'blood_type'] as $field) {
                if (isset($files[$field]) && trim((string) $files[$field]) !== '') {
                    $updates[$field] = trim((string) $files[$field]);
                }
            }
            if ($updates !== []) {
                $application->update($updates);
            }

            $application->increment('correction_round');

            $resubmitted = $this->stateMachine->transition($application, ApplicationStatus::Submitted, $student, [
                'correction_round' => $application->correction_round,
            ]);

            ApplicationStatusChanged::dispatch(
                $resubmitted,
                'application_resubmitted',
                'r'.$resubmitted->correction_round,
                ['action_path' => '/student/status'],
                false,
            );

            return $resubmitted;
        });
    }

    public function withdrawToTrash(Application $application, User $student): void
    {
        if ($application->status === ApplicationStatus::Claimed) {
            throw new DomainException('Claimed ID applications cannot be withdrawn. Submit a Data Privacy Request if needed.');
        }

        $batchId = (string) Str::uuid();
        $now = now();
        $reason = 'Withdrawn by student';

        DB::transaction(function () use ($application, $student, $batchId, $now, $reason): void {
            $activeSchedules = ClaimSchedule::query()
                ->where('application_id', $application->id)
                ->whereIn('status', [ClaimScheduleStatus::ProvisionalHold->value, ClaimScheduleStatus::Scheduled->value])
                ->lockForUpdate()
                ->get();

            foreach ($activeSchedules as $activeSchedule) {
                $slot = ClaimingSlot::query()->whereKey($activeSchedule->claiming_slot_id)->lockForUpdate()->first();
                if ($slot !== null && $slot->booked_count > 0) {
                    $slot->decrement('booked_count');
                }

                $activeSchedule->update([
                    'status' => ClaimScheduleStatus::Cancelled,
                    'active_key' => null,
                    'revoked_at' => $now,
                    'revoked_reason' => $reason,
                ]);
            }

            $fileTrash = app(FileTrashService::class);
            $docs = DB::table('application_documents')
                ->where('application_id', $application->id)
                ->whereNull('deleted_at')
                ->get();

            foreach ($docs as $doc) {
                $fileTrash->moveToTrash(
                    batchId: $batchId,
                    sourceTable: 'application_documents',
                    sourceId: (int) $doc->id,
                    disk: (string) ($doc->disk ?: 'local'),
                    originalPath: (string) $doc->path,
                    mimeType: $doc->mime,
                    sizeBytes: (int) ($doc->size_bytes ?? 0),
                    sha256: $doc->sha256,
                );
            }

            $trashMeta = [
                'deleted_at' => $now,
                'deleted_by' => $student->id,
                'deleted_reason' => $reason,
                'trash_batch_id' => $batchId,
            ];

            DB::table('application_documents')->where('application_id', $application->id)->whereNull('deleted_at')->update($trashMeta);
            DB::table('photo_enhancements')->where('application_id', $application->id)->whereNull('deleted_at')->update($trashMeta);
            DB::table('verification_reviews')->where('application_id', $application->id)->whereNull('deleted_at')->update($trashMeta);
            DB::table('claim_schedules')->where('application_id', $application->id)->whereNull('deleted_at')->update($trashMeta);
            DB::table('applications')->where('id', $application->id)->whereNull('deleted_at')->update($trashMeta);

            DataManagementRun::query()->create([
                'batch_id' => $batchId,
                'actor_id' => $student->id,
                'actor_role' => $student->role?->value ?? 'student',
                'action' => 'trash',
                'category' => 'applications',
                'filters_json' => ['application_id' => $application->id],
                'impact_counts_json' => ['applications' => 1],
                'status' => 'completed',
                'reason' => $reason,
                'started_at' => $now,
                'finished_at' => $now,
                'created_at' => $now,
            ]);

            app(ActivityLogger::class)->log('application.withdrawn_to_trash', $student, null, [
                'application_id' => $application->id,
                'student_number' => $application->student_number,
                'batch_id' => $batchId,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function recordSubmissionConsents(User $student, Application $application, array $data): void
    {
        $granted = $data['consents'] ?? [];
        $docs = $data['consent_documents'] ?? [];
        $ip = $data['_ip'] ?? null;
        $ua = $data['_user_agent'] ?? null;

        $purposes = [
            ConsentPurpose::IdApplicationProcessing,
            ConsentPurpose::PhotoAndSignatureProcessing,
            ConsentPurpose::EnrollmentDataVerification,
            ConsentPurpose::GuardianInformation,
            ConsentPurpose::ClaimingAndPrinting,
            ConsentPurpose::LostIdAffidavit,
            ConsentPurpose::PhotoEnhancementExternalTool,
        ];

        foreach ($purposes as $purpose) {
            if (! empty($granted[$purpose->value])) {
                $this->consentService->record(
                    user: $student,
                    purpose: $purpose,
                    source: 'id_application',
                    application: $application,
                    legalDocumentId: isset($docs[$purpose->value]) ? (int) $docs[$purpose->value] : null,
                    ip: $ip,
                    userAgent: $ua,
                );
            }
        }
    }
}
