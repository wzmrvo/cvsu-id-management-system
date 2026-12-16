<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AcademicStatus;
use App\Enums\ApprovalStatus;
use App\Enums\ConsentPurpose;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\EnrollmentRecord;
use App\Models\ProgramDuration;
use App\Models\Setting;
use App\Models\StudentAccountSetting;
use App\Models\StudentTypeOption;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Legal\ConsentService;
use App\Services\Records\EnrollmentNormalizationService;
use Database\Seeders\StudentTypeOptionSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly ConsentService $consentService,
        private readonly EnrollmentNormalizationService $norm,
    ) {}

    public function create(): View
    {
        if (StudentTypeOption::query()->count() === 0) {
            (new StudentTypeOptionSeeder)->run();
        }

        return view('auth.register', [
            'studentTypes' => StudentTypeOption::query()
                ->where('group', 'student_type')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(),
            'irregularReasons' => StudentTypeOption::query()
                ->where('group', 'irregular_reason')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(),
            'declarationText' => (string) (Setting::getValue('legal.declaration_text', [
                'value' => ConsentPurpose::IdentityDeclaration->checkboxText(),
            ])['value'] ?? ConsentPurpose::IdentityDeclaration->checkboxText()),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $isStaffRequest = $request->string('account_type')->toString() === 'staff';

        if (StudentTypeOption::query()->count() === 0) {
            (new StudentTypeOptionSeeder)->run();
        }

        $record = null;
        $existingAccountSetting = null;
        $studentNumber = null;
        $typeCode = null;
        $reasonCode = null;
        $identityFlag = null;
        $expectedGradYear = null;
        $expectedGradSource = 'tbd';

        if (! $isStaffRequest) {
            $studentNumber = $request->string('student_number')->toString();

            if (User::withTrashed()->where('student_number', $studentNumber)->exists()) {
                $this->activityLogger->log('auth.registration_duplicate_number', null, null, [], $request->ip(), $request->userAgent());

                return back()->withInput()->withErrors([
                    'student_number' => 'We could not match your record. Contact the ID Office.',
                ]);
            }

            $record = EnrollmentRecord::query()->where('student_number', $studentNumber)->first();
            if ($record === null) {
                $this->activityLogger->log('auth.registration_unmatched', null, null, [], $request->ip(), $request->userAgent());

                return back()->withInput()->withErrors([
                    'student_number' => 'We could not match your record. Contact the ID Office.',
                ]);
            }

            $existingAccountSetting = StudentAccountSetting::query()->where('student_number', $studentNumber)->first();
            if ($existingAccountSetting !== null && $existingAccountSetting->academic_status->blocksIdIssuance()) {
                $this->activityLogger->log('auth.registration_blocked_status', null, null, [
                    'academic_status' => $existingAccountSetting->academic_status->value,
                ], $request->ip(), $request->userAgent());

                return back()->withInput()->withErrors([
                    'student_number' => 'Please contact the ID Office.',
                ]);
            }

            $typeCode = $request->string('student_type_code')->toString();
            $typeOption = StudentTypeOption::query()
                ->where('group', 'student_type')
                ->where('code', $typeCode)
                ->where('is_active', true)
                ->first();

            if ($typeOption === null) {
                return back()->withInput()->withErrors(['student_type_code' => 'Please select a valid student type.']);
            }

            $reasonCode = $typeCode === 'irregular' ? $request->string('irregular_reason_code')->toString() : null;
            if ($typeCode === 'irregular') {
                $validReason = StudentTypeOption::query()
                    ->where('group', 'irregular_reason')
                    ->where('code', (string) $reasonCode)
                    ->where('is_active', true)
                    ->exists();
                if (! $validReason) {
                    return back()->withInput()->withErrors(['irregular_reason_code' => 'Please select your irregular student reason.']);
                }
            }

            if (! $this->norm->fullNameMatches($request->string('name')->toString(), $record->first_name, $record->last_name)) {
                $identityFlag = 'name_mismatch';
            } else {
                $snCheck = $this->norm->normalizeStudentNumber($studentNumber);
                if ($snCheck['warnings'] !== []) {
                    $identityFlag = 'number_pattern_unrecognized';
                } elseif ($typeCode === 'new_freshman') {
                    $cohortYear = strlen($studentNumber) >= 4 && str_starts_with($studentNumber, '20')
                        ? (int) substr($studentNumber, 0, 4)
                        : null;
                    $currentYear = (int) now()->format('Y');
                    if ($cohortYear !== null && $cohortYear < ($currentYear - 1)) {
                        $identityFlag = 'type_mismatch';
                    }
                }
            }

            if ($typeOption->graduation_rule === 'auto') {
                $duration = ProgramDuration::query()
                    ->where('program', $record->program)
                    ->where('is_confirmed', true)
                    ->whereNotNull('years')
                    ->first();

                if ($duration !== null && strlen($studentNumber) >= 4 && str_starts_with($studentNumber, '20')) {
                    $expectedGradYear = (int) substr($studentNumber, 0, 4) + (int) $duration->years;
                    $expectedGradSource = 'computed';
                }
            }
        }

        $user = DB::transaction(function () use (
            $request,
            $isStaffRequest,
            $studentNumber,
            $typeCode,
            $reasonCode,
            $identityFlag,
            $expectedGradYear,
            $expectedGradSource,
        ): User {
            $user = User::query()->create([
                'name' => $request->string('name')->toString(),
                'email' => $request->string('email')->lower()->toString(),
                'password' => Hash::make($request->string('password')->toString()),
                'role' => $isStaffRequest ? UserRole::Registrar : UserRole::Student,
                'approval_status' => $isStaffRequest ? ApprovalStatus::Pending : ApprovalStatus::Approved,
                'student_number' => $isStaffRequest ? null : $studentNumber,
                'employee_id' => $isStaffRequest ? $request->string('employee_id')->toString() : null,
                'is_active' => ! $isStaffRequest,
                'email_verified_at' => now(),
            ]);

            if (! $isStaffRequest && $studentNumber !== null) {
                StudentAccountSetting::query()->updateOrCreate(
                    ['student_number' => $studentNumber],
                    [
                        'user_id' => $user->id,
                        'student_type_code' => $typeCode,
                        'irregular_reason_code' => $reasonCode,
                        'declared_type_code' => $typeCode,
                        'declared_reason_code' => $reasonCode,
                        'declared_at' => now(),
                        'expected_graduation_year' => $expectedGradYear,
                        'expected_graduation_source' => $expectedGradSource,
                        'academic_status' => AcademicStatus::Enrolled,
                        'identity_flag' => $identityFlag,
                    ],
                );
            }

            return $user;
        });

        $docs = $request->input('consent_documents', []);
        $this->consentService->record(
            user: $user,
            purpose: ConsentPurpose::AccountRegistration,
            source: 'register',
            legalDocumentId: isset($docs['account_registration']) ? (int) $docs['account_registration'] : null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        if (! $isStaffRequest) {
            $this->consentService->record(
                user: $user,
                purpose: ConsentPurpose::IdentityDeclaration,
                source: 'register',
                legalDocumentId: isset($docs['identity_declaration']) ? (int) $docs['identity_declaration'] : null,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        }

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
