<?php

namespace App\Http\Controllers\Staff;

use App\Enums\ApprovalStatus;
use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\User;
use App\Services\Notifications\DirectEmailService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirectEmailController extends Controller
{
    public function __construct(private readonly DirectEmailService $emailService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $role = $user->isAdmin() ? 'admin' : 'registrar';

        $recentLogs = NotificationLog::query()
            ->where('template', 'direct_formal_email')
            ->with('user:id,public_id,name,email,role')
            ->latest('id')
            ->limit(15)
            ->get();

        return view('staff.email.index', [
            'role' => $role,
            'recentLogs' => $recentLogs,
            'mailTransport' => config('mail.default'),
            'canTypeUnlisted' => $user->isAdmin(),
        ]);
    }

    public function searchUsers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $users = User::query()
            ->where('is_active', true)
            ->where('approval_status', ApprovalStatus::Approved)
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($sub) use ($q): void {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('student_number', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->limit(25)
            ->get(['public_id', 'name', 'email', 'role', 'student_number'])
            ->map(fn (User $u): array => [
                'public_id' => $u->public_id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => ucfirst($u->role->value),
                'student_number' => $u->student_number,
            ]);

        return response()->json(['users' => $users]);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recipient_public_id' => ['nullable', 'string', 'max:40'],
            'typed_email' => ['nullable', 'email:rfc', 'max:255'],
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'body' => ['required', 'string', 'min:5', 'max:4000'],
            'include_sign_in_button' => ['nullable', 'boolean'],
        ]);

        $recipient = null;
        if (! empty($data['recipient_public_id'])) {
            $recipient = User::query()
                ->where('public_id', $data['recipient_public_id'])
                ->first();

            if ($recipient === null) {
                return back()->withInput()->withErrors(['recipient_public_id' => 'Selected recipient was not found.']);
            }
        }

        try {
            $log = $this->emailService->send(
                sender: $request->user(),
                recipient: $recipient,
                typedEmail: $data['typed_email'] ?? null,
                subject: $data['subject'],
                body: $data['body'],
                includeSignInButton: (bool) ($data['include_sign_in_button'] ?? false),
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['recipient_public_id' => $e->getMessage()]);
        }

        if ($log->status === 'failed') {
            return back()->withInput()->withErrors([
                'email' => 'Email delivery failed: '.($log->error ?? 'Check your SMTP settings and try again.'),
            ]);
        }

        $targetLabel = $recipient?->email ?? ($data['typed_email'] ?? 'recipient');

        return back()->with('status', "Formal email sent to {$targetLabel}.");
    }
}
