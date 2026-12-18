<?php

namespace App\Http\Controllers\Registrar;

use App\Enums\ApplicationStatus;
use App\Enums\ConsentPurpose;
use App\Enums\DocumentType;
use App\Enums\PrintJobDriver;
use App\Enums\ReviewDecision;
use App\Enums\SecondVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\CardTemplate;
use App\Models\ClaimingSlot;
use App\Models\ClaimSchedule;
use App\Models\EnrollmentImport;
use App\Models\PrintJob;
use App\Services\ActivityLogger;
use App\Services\ClaimingCalendarService;
use App\Services\ClaimingService;
use App\Services\CsvEnrollmentImportService;
use App\Services\DocumentStore;
use App\Services\GdPhotoEnhancer;
use App\Services\Legal\ConsentService;
use App\Services\Printing\CardRenderer;
use App\Services\Printing\PrintJobService;
use App\Services\VerificationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrarController extends Controller
{
    public function overview(): View
    {
        return view('registrar.overview', [
            'pendingCount' => Application::query()->where('status', ApplicationStatus::Submitted->value)->count(),
            'scheduledCount' => Application::query()->where('status', ApplicationStatus::Scheduled->value)->count(),
            'claimedCount' => Application::query()->where('status', ApplicationStatus::Claimed->value)->count(),
            'missedCount' => Application::query()->where('status', ApplicationStatus::Missed->value)->count(),
            'recentQueue' => Application::query()
                ->whereIn('status', [ApplicationStatus::Submitted->value, ApplicationStatus::NeedsCorrection->value])
                ->with('activeSchedule.claimingSlot')
                ->latest('submitted_at')
                ->limit(10)
                ->get(),
        ]);
    }

    public function verification(Request $request): View
    {
        $query = Application::query()
            ->whereIn('status', [ApplicationStatus::Submitted->value, ApplicationStatus::NeedsCorrection->value])
            ->with(['activeSchedule.claimingSlot']);

        if ($search = trim($request->string('q')->toString())) {
            $query->where(function ($q) use ($search): void {
                $q->where('student_number', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%");
            });
        }

        if ($type = $request->string('type')->toString()) {
            $query->where('type', $type);
        }

        $applications = $query->orderBy('submitted_at')->paginate(20)->withQueryString();

        return view('registrar.verification', ['applications' => $applications]);
    }

    public function review(Request $request): View
    {
        $application = null;
        if ($publicId = $request->string('application')->toString()) {
            $application = Application::query()
                ->where('public_id', $publicId)
                ->with(['documents', 'enrollmentRecord', 'activeSchedule.claimingSlot', 'reviews'])
                ->first();
        }

        return view('registrar.review', ['application' => $application]);
    }

    public function decide(Request $request, Application $application, VerificationService $verificationService): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,needs_correction,rejected'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'checklist' => ['nullable', 'array'],
            'flagged_items' => ['nullable', 'array'],
            'flagged_items.*' => ['string', 'in:photo,signature,guardian,address,blood_type,affidavit'],
            'eligibility_override' => ['nullable', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $checklist = $data['checklist'] ?? [];
        if (($data['decision'] ?? '') === 'needs_correction' && ! empty($data['flagged_items'])) {
            $checklist['flagged_items'] = array_values(array_unique($data['flagged_items']));
        }

        try {
            $verificationService->decide(
                application: $application,
                reviewer: $request->user(),
                decision: ReviewDecision::from($data['decision']),
                remarks: $data['remarks'] ?? null,
                checklist: $checklist,
                eligibilityOverrideConfirmed: (bool) ($data['eligibility_override'] ?? false),
                overrideReason: $data['override_reason'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }

        return redirect()->route('registrar.verification')->with('status', 'Verification decision recorded.');
    }

    public function spotEdit(Request $request, Application $application, VerificationService $verificationService): RedirectResponse
    {
        $data = $request->validate([
            'last_name' => ['sometimes', 'string', 'max:100'],
            'first_name' => ['sometimes', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'program' => ['sometimes', 'string', 'max:180'],
            'sex' => ['sometimes', 'in:Male,Female'],
            'blood_type' => ['sometimes', 'string', 'max:16'],
            'guardian_name' => ['sometimes', 'string', 'max:120'],
            'guardian_contact' => ['sometimes', 'string', 'max:32'],
        ]);

        $verificationService->spotEdit($application, $request->user(), $data);

        return back()->with('status', 'Student details updated on the spot.');
    }

    public function enhancePhoto(Request $request, Application $application, GdPhotoEnhancer $enhancer): RedirectResponse
    {
        $data = $request->validate([
            'operations' => ['required', 'array'],
            'instruction' => ['nullable', 'string', 'max:255'],
        ]);

        $source = $application->documents()->where('type', 'photo_submitted')->where('state', 'active')->firstOrFail();

        try {
            $enhancer->enhance($source, $data['operations'], $request->user(), $data['instruction'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['enhance' => $e->getMessage()]);
        }

        return back()->with('status', 'Photo enhanced into a new derived version (original preserved).');
    }

    public function replacePhoto(Request $request, Application $application, DocumentStore $documents, ActivityLogger $audit): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $source = $application->documents()->where('type', DocumentType::PhotoSubmitted)->where('state', 'active')->first();
        $replaced = $documents->storeUpload($application, DocumentType::PhotoEnhanced, $request->file('photo'), $request->user(), $source);

        $audit->log(
            'registrar.photo.replaced',
            $request->user(),
            $application,
            ['document_id' => $replaced->id],
            $request->ip(),
            $request->userAgent(),
        );

        return back()->with('status', 'Finalized 1x1 photo uploaded (original preserved).');
    }

    public function claiming(Request $request, ClaimingService $claimingService): View
    {
        $lookup = null;
        if ($ref = $request->string('ref')->toString()) {
            $lookup = $claimingService->lookupByReference($ref);
        }

        return view('registrar.claiming', ['lookup' => $lookup]);
    }

    public function claimingCalendar(): View
    {
        $slots = ClaimingSlot::query()->orderBy('slot_date')->orderBy('starts_at')->get();

        return view('registrar.claiming-calendar', ['slots' => $slots]);
    }

    public function updateCalendarDate(Request $request, ClaimingCalendarService $calendar): RedirectResponse
    {
        $data = $request->validate([
            'slot_date' => ['nullable', 'required_without:slot_dates', 'date'],
            'slot_dates' => ['nullable', 'required_without:slot_date', 'array', 'min:1', 'max:62'],
            'slot_dates.*' => ['required', 'date'],
            'mode' => ['required', 'in:all_day,am_only,pm_only,custom,unavailable'],
            'blocked_reason' => ['nullable', 'string', 'max:180'],
            'custom_label' => ['nullable', 'string', 'max:32'],
            'custom_starts_at' => ['nullable', 'required_if:mode,custom', 'date_format:H:i'],
            'custom_ends_at' => ['nullable', 'required_if:mode,custom', 'date_format:H:i', 'after:custom_starts_at'],
            'custom_capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $dates = ! empty($data['slot_dates']) ? $data['slot_dates'] : [$data['slot_date']];
        $count = $calendar->updateDates($dates, $data['mode'], $request->user(), $data);

        $statusMessage = $count === 1
            ? "Claiming calendar updated for {$dates[0]}."
            : "Claiming calendar updated for {$count} dates ({$calendar->modeLabel($data['mode'])}).";

        return back()->with('status', $statusMessage);
    }

    public function toggleSlot(Request $request, ClaimingSlot $slot): RedirectResponse
    {
        $data = $request->validate([
            'is_open' => ['required', 'boolean'],
            'blocked_reason' => ['nullable', 'string', 'max:180'],
        ]);

        $slot->update([
            'is_open' => (bool) $data['is_open'],
            'blocked_reason' => $data['is_open'] ? null : ($data['blocked_reason'] ?? 'Unavailable / Event'),
        ]);

        return back()->with('status', 'Claiming slot updated.');
    }

    public function verifySecond(Request $request, ClaimSchedule $schedule, ClaimingService $claimingService, ConsentService $consentService): RedirectResponse
    {
        if ($request->boolean('student_refused')) {
            app(ActivityLogger::class)->log('claim.refusal_escalated', $request->user(), $schedule->application, [
                'schedule_id' => $schedule->id,
            ], $request->ip(), $request->userAgent());

            return back()->with('status', 'Student refusal recorded and escalated to the University Registrar.');
        }

        $data = $request->validate([
            'photo_status' => ['required', 'in:photo_valid,photo_invalid'],
            'info_check_passed' => ['nullable', 'boolean'],
            'face_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'enhanced_photo_data' => ['nullable', 'string'],
        ]);

        if ($data['photo_status'] === 'photo_invalid' && ! $request->hasFile('face_photo') && empty($data['enhanced_photo_data'])) {
            return back()->withErrors([
                'second_verification' => 'Please upload a replacement 1×1 photo when the submitted photo does not match.',
            ]);
        }

        try {
            $claimingService->recordSecondVerification(
                schedule: $schedule,
                staff: $request->user(),
                photoStatus: SecondVerificationStatus::from($data['photo_status']),
                infoCheckPassed: (bool) ($data['info_check_passed'] ?? true),
                facePhoto: $request->file('face_photo'),
                enhancedPhotoData: $data['enhanced_photo_data'] ?? null,
            );

            $schedule->loadMissing('application.user');
            if ($schedule->application?->user !== null) {
                $consentService->record(
                    user: $schedule->application->user,
                    purpose: ConsentPurpose::ClaimingAndPrinting,
                    source: 'claiming_desk',
                    application: $schedule->application,
                    ip: $request->ip(),
                    userAgent: $request->userAgent(),
                );
            }
        } catch (DomainException $e) {
            return back()->withErrors(['second_verification' => $e->getMessage()]);
        }

        return back()->with('status', $data['photo_status'] === 'photo_invalid'
            ? 'Replacement photo saved and ready for ID printing.'
            : 'Identity verified using submitted photo and signature. Ready to print.');
    }

    public function captureDeskSignature(Request $request, ClaimSchedule $schedule, ClaimingService $claimingService, DocumentStore $documents): RedirectResponse
    {
        $data = $request->validate([
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'signature_data' => ['nullable', 'string'],
            'signature_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $hasPhoto = $request->hasFile('photo');
        $hasSignature = ! empty($data['signature_data']) || $request->hasFile('signature_file');

        if (! $hasPhoto && ! $hasSignature) {
            return back()->withErrors(['signature' => 'Please draw/upload a desk signature or select a desk photo first.']);
        }

        $claim = $schedule->application->claim;
        if ($claim === null) {
            return back()->withErrors(['signature' => 'Complete second verification first.']);
        }

        try {
            if ($hasPhoto) {
                $photoDoc = $documents->storeUpload($claim->application, DocumentType::PhotoFaceToFace, $request->file('photo'), $request->user());
                $claim->update(['face_document_id' => $photoDoc->id]);
                app(ActivityLogger::class)->log('claim.face_photo_updated', $request->user(), $claim->application, [
                    'document_id' => $photoDoc->id,
                ]);
            }

            if ($request->hasFile('signature_file')) {
                $doc = $documents->storeUpload($claim->application, DocumentType::Signature, $request->file('signature_file'), $request->user());
                $claim->update([
                    'signature_document_id' => $doc->id,
                    'signature_attempts' => $claim->signature_attempts + 1,
                ]);
                app(ActivityLogger::class)->log('claim.signature_captured', $request->user(), $claim->application, [
                    'attempts' => $claim->signature_attempts,
                ]);
            } elseif (! empty($data['signature_data'])) {
                $claimingService->captureSignature($claim, $request->user(), (string) $data['signature_data']);
            }
        } catch (DomainException $e) {
            return back()->withErrors(['signature' => $e->getMessage()]);
        }

        return back()->with('status', 'Desk photo and/or signature saved.');
    }

    public function createPrintJob(Request $request, Application $application, PrintJobService $printJobService): RedirectResponse
    {
        $data = $request->validate([
            'driver' => ['nullable', 'in:browser,agent,pdf'],
            'reprint_reason' => ['nullable', 'string', 'max:255'],
            'eligibility_checklist_confirmed' => ['nullable', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $printJobService->createJob(
                application: $application,
                staff: $request->user(),
                driver: PrintJobDriver::from($data['driver'] ?? 'browser'),
                reprintReason: $data['reprint_reason'] ?? null,
                eligibilityChecklistConfirmed: $request->has('eligibility_checklist_confirmed')
                    ? (bool) $data['eligibility_checklist_confirmed']
                    : true,
                overrideReason: $data['override_reason'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->withErrors(['print' => $e->getMessage()]);
        } catch (\Throwable $e) {
            $errorId = (string) Str::uuid();
            Log::error('Print job creation failed', [
                'error_id' => $errorId,
                'application_id' => $application->id,
                'exception' => $e->getMessage(),
            ]);

            return back()->withErrors(['print' => "Could not create print job (ref: {$errorId})."]);
        }

        return back()->with('status', 'Print job created.');
    }

    public function markJobPrinted(Request $request, PrintJob $job, PrintJobService $printJobService): RedirectResponse
    {
        try {
            $printJobService->markPrinted($job, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['print' => $e->getMessage()]);
        } catch (\Throwable $e) {
            $errorId = (string) Str::uuid();
            Log::error('Print job creation failed', [
                'error_id' => $errorId,
                'application_id' => $application->id,
                'exception' => $e->getMessage(),
            ]);

            return back()->withErrors(['print' => "Could not create print job (ref: {$errorId})."]);
        }

        return back()->with('status', 'Print job marked as printed.');
    }

    public function previewPdf(Application $application, CardRenderer $renderer): Response|RedirectResponse
    {
        $template = CardTemplate::query()->where('is_active', true)->latest('version')->first();
        if ($template === null) {
            return back()->withErrors(['print' => 'No active card template is configured.']);
        }

        try {
            $binary = $renderer->renderBinary($application, $template);

            return response($binary, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="preview-'.$application->student_number.'.pdf"',
            ]);
        } catch (\Throwable $e) {
            return back()->withErrors(['print' => 'Could not render ID card PDF preview.']);
        }
    }

    public function streamPrintJobPdf(PrintJob $job): StreamedResponse|RedirectResponse
    {
        try {
            if ($job->file_path === null || ! Storage::disk('local')->exists($job->file_path)) {
                return back()->withErrors(['print' => 'The print PDF file is no longer available on server storage. Please click Reprint CR80 PDF to regenerate it.']);
            }

            return Storage::disk('local')->response($job->file_path, "cvsu-card-job-{$job->id}.pdf", [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="cvsu-card-job-'.$job->id.'.pdf"',
            ]);
        } catch (\Throwable $e) {
            return back()->withErrors(['print' => 'Could not open print PDF: '.$e->getMessage()]);
        }
    }

    public function markClaimed(Request $request, Application $application, ClaimingService $claimingService): RedirectResponse
    {
        $claim = $application->claim;
        if ($claim === null) {
            return back()->withErrors(['claim' => 'No claim record found.']);
        }

        try {
            $claimingService->markClaimed($claim, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['claim' => $e->getMessage()]);
        } catch (\Throwable $e) {
            $errorId = (string) Str::uuid();
            Log::error('Mark claimed failed', [
                'error_id' => $errorId,
                'application_id' => $application->id,
                'exception' => $e->getMessage(),
            ]);

            return back()->withErrors(['claim' => "Could not mark ID as claimed (ref: {$errorId})."]);
        }

        return back()->with('status', 'ID marked as claimed.');
    }

    public function noShows(): View
    {
        $missedSchedules = ClaimSchedule::query()
            ->where('status', 'missed')
            ->with(['application', 'claimingSlot'])
            ->latest('revoked_at')
            ->paginate(20);

        return view('registrar.no-shows', ['missedSchedules' => $missedSchedules]);
    }

    public function records(): View
    {
        $applications = Application::query()->latest('id')->paginate(25);
        $imports = EnrollmentImport::query()->latest('id')->limit(10)->get();

        return view('registrar.records', [
            'applications' => $applications,
            'imports' => $imports,
        ]);
    }

    public function document(ApplicationDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);

        return Storage::disk($document->disk)->response($document->path, $document->original_name, [
            'Content-Type' => $document->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function importCsv(Request $request, CsvEnrollmentImportService $importer): RedirectResponse
    {
        $data = $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'dry_run' => ['nullable', 'boolean'],
        ]);

        $import = $importer->import($request->file('csv'), $request->user(), (bool) ($data['dry_run'] ?? false));

        return back()->with('status', "CSV import {$import->status}: {$import->rows_ok} ok, {$import->rows_failed} failed.");
    }
}
