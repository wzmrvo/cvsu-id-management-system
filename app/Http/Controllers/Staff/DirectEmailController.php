<?php

namespace App\Http\Controllers\Staff;

use App\Enums\ApprovalStatus;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DirectEmailController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $role = $user->isAdmin() ? 'admin' : 'registrar';
        $allowedDomains = Setting::getValue('mail.allowed_domains', ['domains' => ['cvsu.edu.ph']])['domains'] ?? ['cvsu.edu.ph'];

        return view('staff.email.index', [
            'role' => $role,
            'canTypeUnlisted' => $user->isAdmin(),
            'allowedDomains' => array_values(array_map('strtolower', (array) $allowedDomains)),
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

    public function logComposeOpened(Request $request): JsonResponse
    {
        $data = $request->validate([
            'recipient_public_id' => ['nullable', 'string', 'max:40'],
            'typed_email' => ['nullable', 'email:rfc', 'max:255'],
            'preset' => ['nullable', 'string', 'max:64'],
        ]);

        $recipientUser = null;
        $meta = [
            'role' => $request->user()->role->value,
            'preset' => $data['preset'] ?? 'custom',
        ];

        if (! empty($data['recipient_public_id'])) {
            $recipientUser = User::query()->where('public_id', $data['recipient_public_id'])->first();
            if ($recipientUser === null) {
                return response()->json(['message' => 'Recipient not found.'], 404);
            }
            $meta['recipient_user_id'] = $recipientUser->id;
        } elseif (! empty($data['typed_email'])) {
            abort_unless($request->user()->isAdmin(), 403);
            $normalized = strtolower(trim($data['typed_email']));
            $allowed = Setting::getValue('mail.allowed_domains', ['domains' => ['cvsu.edu.ph']])['domains'] ?? ['cvsu.edu.ph'];
            $domain = Str::after($normalized, '@');
            if (! in_array($domain, array_map('strtolower', (array) $allowed), true)) {
                return response()->json(['message' => 'Typed email must belong to an allowed CvSU domain.'], 422);
            }
            $meta['recipient_domain'] = $domain;
        } else {
            return response()->json(['message' => 'Recipient is required.'], 422);
        }

        $this->activityLogger->log('email.gmail_compose_opened', $request->user(), $recipientUser, $meta, $request->ip(), $request->userAgent());

        return response()->json(['logged' => true]);
    }
}
