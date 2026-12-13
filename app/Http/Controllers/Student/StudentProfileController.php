<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('student.profile', [
            'user' => $request->user(),
        ]);
    }

    public function notifications(Request $request): View
    {
        $logs = NotificationLog::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(20);

        return view('student.notifications', [
            'logs' => $logs,
        ]);
    }
}
