<?php

namespace App\Http\Controllers\Auth;

use App\Enums\ApprovalStatus;
use App\Enums\ConsentPurpose;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Legal\ConsentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly ConsentService $consentService,
    ) {}

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $isStaffRequest = $request->string('account_type')->toString() === 'staff';

        $user = User::query()->create([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->lower()->toString(),
            'password' => Hash::make($request->string('password')->toString()),
            'role' => $isStaffRequest ? UserRole::Registrar : UserRole::Student,
            'approval_status' => $isStaffRequest ? ApprovalStatus::Pending : ApprovalStatus::Approved,
            'student_number' => $isStaffRequest ? null : $request->string('student_number')->toString(),
            'employee_id' => $isStaffRequest ? $request->string('employee_id')->toString() : null,
            'is_active' => ! $isStaffRequest,
            'email_verified_at' => now(),
        ]);

        $docs = $request->input('consent_documents', []);
        $this->consentService->record(
            user: $user,
            purpose: ConsentPurpose::AccountRegistration,
            source: 'register',
            legalDocumentId: isset($docs['account_registration']) ? (int) $docs['account_registration'] : null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        if ($request->boolean('consents.email_notifications')) {
            $this->consentService->record(
                user: $user,
                purpose: ConsentPurpose::EmailNotifications,
                source: 'register',
                legalDocumentId: isset($docs['email_notifications']) ? (int) $docs['email_notifications'] : null,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        }

        if ($isStaffRequest && $request->boolean('consents.acceptable_use')) {
            $this->consentService->record(
                user: $user,
                purpose: ConsentPurpose::AcceptableUse,
                source: 'register_staff',
                legalDocumentId: isset($docs['acceptable_use']) ? (int) $docs['acceptable_use'] : null,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        }

        $this->activityLogger->log(
            action: $isStaffRequest ? 'auth.staff_requested' : 'auth.registered',
            actor: $user,
            subject: $user,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        if ($isStaffRequest) {
            return redirect()->route('register')->with('staff_pending', $user->email);
        }

        Auth::login($user);

        return redirect()->route('student.dashboard');
    }
}
