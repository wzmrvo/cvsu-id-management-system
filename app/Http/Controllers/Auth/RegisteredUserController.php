<?php

namespace App\Http\Controllers\Auth;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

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
