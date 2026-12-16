<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreApplicationRequest;
use App\Models\Application;
use App\Models\ClaimingSlot;
use App\Models\Setting;
use App\Services\ApplicationSubmissionService;
use App\Services\DataManagement\FileStorageMeter;
use App\Services\EnrollmentLookupService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentApplicationController extends Controller
{
    public function __construct(
        private readonly EnrollmentLookupService $lookupService,
        private readonly ApplicationSubmissionService $submissionService,
    ) {}

    public function create(Request $request): View
    {
        $corSetting = Setting::getValue('cor_required', ['enabled' => false]);
        $activeApplication = Application::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['submitted', 'needs_correction', 'approved', 'scheduled', 'missed'])
            ->with(['activeSchedule.claimingSlot'])
            ->latest('id')
            ->first();

        $claimedApplication = Application::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'claimed')
            ->latest('id')
            ->first();

        return view('student.application', [
            'user' => $request->user(),
            'corRequired' => (bool) ($corSetting['enabled'] ?? false),
            'activeApplication' => $activeApplication,
            'claimedApplication' => $claimedApplication,
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $studentNumber = $request->string('student_number')->toString();
        $record = $this->lookupService->findByStudentNumber($studentNumber);

        if ($record === null) {
            return response()->json(['found' => false, 'message' => 'Student number not found in the CvSU enrollment record.'], 404);
        }

        return response()->json(['found' => true, 'record' => $record]);
    }

    public function slots(Request $request): JsonResponse
    {
        $minDate = now()->addDays(2)->toDateString();

        $slots = ClaimingSlot::query()
            ->where('slot_date', '>=', $minDate)
            ->orderBy('slot_date')
            ->orderBy('starts_at')
            ->get()
            ->map(fn (ClaimingSlot $slot): array => [
                'id' => $slot->id,
                'slot_date' => $slot->slot_date,
                'label' => $slot->label,
                'starts_at' => $slot->starts_at,
                'ends_at' => $slot->ends_at,
                'capacity' => $slot->capacity,
                'remaining' => $slot->remainingCapacity(),
                'is_open' => $slot->is_open,
                'blocked_reason' => $slot->blocked_reason,
            ]);

        return response()->json(['slots' => $slots]);
    }

    public function store(StoreApplicationRequest $request): RedirectResponse
    {
        $hasActive = Application::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['submitted', 'needs_correction', 'approved', 'scheduled', 'missed'])
            ->exists();

        if ($hasActive) {
            return back()->withErrors([
                'application' => 'You already have an active ID application in progress or scheduled for claiming.',
            ]);
        }

        $hasClaimed = Application::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'claimed')
            ->exists();

        if ($hasClaimed && $request->input('type') !== 'replacement') {
            return back()->withErrors([
                'type' => 'You have already claimed your Student ID. Please submit a Lost ID Replacement application instead.',
            ])->withInput();
        }

        if (app(FileStorageMeter::class)->isUploadBlocked()) {
            return back()->withErrors([
                'application' => 'File storage is currently full (95%+). New uploads are temporarily paused; please contact the administrator.',
            ])->withInput();
        }

        try {
            $application = $this->submissionService->submit(
                student: $request->user(),
                data: array_merge($request->validated(), [
                    '_ip' => $request->ip(),
                    '_user_agent' => $request->userAgent(),
                ]),
                files: [
                    'photo' => $request->file('photo'),
                    'enhanced_photo_data' => $request->input('enhanced_photo_data'),
                    'signature_file' => $request->file('signature_file'),
                    'signature_data' => $request->input('signature_data'),
                    'affidavit' => $request->file('affidavit'),
                    'cor' => $request->file('cor'),
                ],
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['application' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors([
                'application' => 'We could not process your uploaded files right now. Please verify your photo/signature file and try again.',
            ]);
        }

        return redirect()->route('student.submitted', ['application' => $application->public_id]);
    }

    public function submitted(Request $request): View
    {
        $application = Application::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->first();

        return view('student.submitted', ['application' => $application]);
    }
}
