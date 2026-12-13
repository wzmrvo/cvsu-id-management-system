<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $application = Application::query()
            ->where('user_id', $user->id)
            ->with(['activeSchedule.claimingSlot'])
            ->latest('id')
            ->first();

        return view('student.dashboard', [
            'user' => $user,
            'application' => $application,
        ]);
    }
}
