<?php

namespace App\Http\Controllers;

use App\Enums\ConsentPurpose;
use App\Enums\DataSubjectRequestStatus;
use App\Enums\DataSubjectRequestType;
use App\Models\DataSubjectRequest;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\Legal\ConsentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
}
