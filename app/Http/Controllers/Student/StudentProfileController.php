<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class StudentProfileController extends Controller
{
    use AuthorizesRequests;

    public function show(Request $request): View
    {
        return view('student.profile', [
            'user' => $request->user(),
        ]);
    }

    public function notifications(Request $request): View
    {
        $user = $request->user();
        $notifications = $user->notifications()->latest()->paginate(20);
        $unreadCount = $user->unreadNotifications()->count();

        return view('student.notifications', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function markNotificationRead(Request $request, string $id): RedirectResponse
    {
        $notification = DatabaseNotification::query()->findOrFail($id);
        $this->authorize('update', $notification);

        $notification->markAsRead();

        $actionUrl = (string) ($notification->data['action_url'] ?? '');
        if ($request->boolean('follow') && $actionUrl !== '') {
            return redirect($actionUrl);
        }

        return back()->with('status', 'Notification marked as read.');
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
