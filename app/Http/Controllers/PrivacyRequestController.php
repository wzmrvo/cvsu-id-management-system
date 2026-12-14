<?php

namespace App\Http\Controllers;

use App\Enums\ConsentPurpose;
use App\Enums\DataSubjectRequestStatus;
use App\Enums\DataSubjectRequestType;
use App\Models\Consent;
use App\Models\DataSubjectRequest;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\Legal\ConsentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivacyRequestController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string'],
            'details' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $type = DataSubjectRequestType::from($data['type']);
        $dueDaysRaw = Setting::getValue('legal.dsr_due_days', ['value' => '[TO BE CONFIRMED BY THE UNIVERSITY]'])['value'] ?? null;
        $dueAt = is_numeric($dueDaysRaw) ? now()->addDays((int) $dueDaysRaw) : null;

        $dsr = DataSubjectRequest::query()->create([
            'user_id' => $request->user()->id,
            'type' => $type,
            'details' => $data['details'],
            'status' => DataSubjectRequestStatus::Received,
            'due_at' => $dueAt,
        ]);

        $this->activityLogger->log('dsr.submitted', $request->user(), $dsr, [
            'type' => $type->value,
        ], $request->ip(), $request->userAgent());

        return back()->with('status', 'Your privacy request has been received (Ref: '.$dsr->public_id.').');
    }

    public function withdrawConsent(Request $request, ConsentService $consentService): RedirectResponse
    {
        $data = $request->validate([
            'purpose' => ['required', 'string'],
        ]);

        $purpose = ConsentPurpose::from($data['purpose']);
        $consentService->withdraw(
            user: $request->user(),
            purpose: $purpose,
            source: 'student_profile_privacy',
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return back()->with('status', "Consent withdrawn for {$purpose->label()}.");
    }

    public function downloadMyData(Request $request): StreamedResponse
    {
        $user = $request->user()->load([
            'applications.activeSchedule.claimingSlot',
            'applications.documents',
            'applications.claim',
        ]);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'public_id' => $user->public_id,
                'name' => $user->name,
                'email' => $user->email,
                'student_number' => $user->student_number,
                'role' => $user->role->value,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'applications' => $user->applications->map(fn ($app): array => [
                'public_id' => $app->public_id,
                'type' => $app->type->value,
                'status' => $app->status->value,
                'student_number' => $app->student_number,
                'last_name' => $app->last_name,
                'first_name' => $app->first_name,
                'middle_name' => $app->middle_name,
                'program' => $app->program,
                'sex' => $app->sex,
                'blood_type' => $app->blood_type,
                'province' => $app->province,
                'city_municipality' => $app->city_municipality,
                'barangay' => $app->barangay,
                'street_address' => $app->street_address,
                'guardian_name' => $app->guardian_name,
                'guardian_contact' => $app->guardian_contact,
                'submitted_at' => $app->submitted_at?->toIso8601String(),
                'claiming_schedule' => $app->activeSchedule ? [
                    'reference_no' => $app->activeSchedule->reference_no,
                    'status' => $app->activeSchedule->status->value,
                    'slot_date' => $app->activeSchedule->claimingSlot?->slot_date,
                ] : null,
                'documents' => $app->documents->map(fn ($doc): array => [
                    'type' => $doc->type->value,
                    'original_name' => $doc->original_name,
                    'state' => $doc->state->value,
                    'created_at' => $doc->created_at?->toIso8601String(),
                ])->values()->all(),
            ])->values()->all(),
            'consents' => Consent::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->get(['purpose', 'granted', 'granted_at', 'withdrawn_at', 'source', 'created_at'])
                ->toArray(),
            'data_subject_requests' => DataSubjectRequest::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->get(['public_id', 'type', 'status', 'created_at', 'closed_at'])
                ->toArray(),
        ];

        $this->activityLogger->log('dsr.data_exported', $user, $user, [], $request->ip(), $request->userAgent());

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, 'cvsu-my-privacy-data-'.now()->format('Ymd').'.json', [
            'Content-Type' => 'application/json',
        ]);
    }
}
