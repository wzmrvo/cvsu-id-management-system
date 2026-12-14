<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\MessageCategory;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\MessageThread;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Messaging\AnnouncementService;
use App\Services\Messaging\MessageService;
use DomainException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminMessageController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly MessageService $messageService,
        private readonly AnnouncementService $announcementService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request): View
    {
        $threads = MessageThread::query()
            ->visibleTo($request->user()->id)
            ->where(function ($q) use ($request): void {
                $q->where('created_by', $request->user()->id)
                    ->orWhereHas('messages.recipients', fn ($rq) => $rq->where('user_id', $request->user()->id));
            })
            ->with(['latestMessage', 'creator'])
            ->latest('last_message_at')
            ->paginate(20);

        $announcements = Announcement::query()->with(['message.thread'])->latest('id')->limit(10)->get();
        $unreadCounts = MessageRecipient::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->join('messages', 'messages.id', '=', 'message_recipients.message_id')
            ->selectRaw('messages.thread_id, count(*) as total')
            ->groupBy('messages.thread_id')
            ->pluck('total', 'thread_id')
            ->all();

        return view('admin.messages.index', [
            'threads' => $threads,
            'unreadCounts' => $unreadCounts,
            'announcements' => $announcements,
            'allowedDomains' => (string) (Setting::getValue('mail.allowed_domains', ['value' => 'cvsu.edu.ph'])['value'] ?? 'cvsu.edu.ph'),
        ]);
    }

    public function searchUsers(Request $request): JsonResponse
    {
        $q = trim($request->string('q')->toString());

        $users = User::query()
            ->where('is_active', true)
            ->where('approval_status', ApprovalStatus::Approved->value)
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($sub) use ($q): void {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('student_number', 'like', "%{$q}%")
                        ->orWhere('employee_id', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['public_id', 'name', 'email', 'role', 'student_number', 'employee_id']);

        return response()->json(['users' => $users]);
    }

    public function create(): View
    {
        $accounts = User::query()
            ->where('is_active', true)
            ->where('approval_status', ApprovalStatus::Approved->value)
            ->orderBy('name')
            ->limit(200)
            ->get(['id', 'public_id', 'name', 'email', 'role']);

        return view('admin.messages.create', [
            'accounts' => $accounts,
            'allowedDomains' => (string) (Setting::getValue('mail.allowed_domains', ['value' => 'cvsu.edu.ph'])['value'] ?? 'cvsu.edu.ph'),
            'threshold' => (int) (Setting::getValue('messaging.announcement_confirm_threshold', ['value' => 50])['value'] ?? 50),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:direct,announcement'],
            'recipient_public_id' => ['nullable', 'string'],
            'typed_email' => ['nullable', 'email'],
            'roles' => ['nullable', 'array'],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string'],
            'contains_no_personal_data' => ['nullable', 'boolean'],
            'confirm_word' => ['nullable', 'string'],
        ]);

        try {
            if ($data['mode'] === 'announcement') {
                $roles = array_values(array_intersect((array) ($data['roles'] ?? ['student']), ['student', 'registrar']));
                $ann = $this->announcementService->createDraft($request->user(), $data['subject'], $data['body'], ['roles' => $roles]);
                $this->announcementService->confirmAndQueue(
                    announcement: $ann,
                    actor: $request->user(),
                    containsNoPersonalData: (bool) ($data['contains_no_personal_data'] ?? false),
                    confirmWord: $data['confirm_word'] ?? null,
                    ip: $request->ip(),
                    userAgent: $request->userAgent(),
                );

                return redirect()->route('admin.messages.index')->with('status', 'Announcement queued.');
            }

            $recipient = ! empty($data['recipient_public_id'])
                ? User::query()->where('public_id', $data['recipient_public_id'])->first()
                : null;

            $thread = $this->messageService->createDirectThread(
                sender: $request->user(),
                recipient: $recipient,
                category: MessageCategory::Account,
                rawSubject: $data['subject'],
                rawBody: $data['body'],
                typedEmail: $recipient === null ? ($data['typed_email'] ?? null) : null,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['body' => $e->getMessage()]);
        }

        return redirect()->route('admin.messages.show', $thread)->with('status', 'Message sent.');
    }

    public function show(Request $request, MessageThread $thread): View
    {
        $this->authorize('view', $thread);
        $this->messageService->markThreadRead($thread, $request->user());
        $thread->load(['messages' => fn ($q) => $q->whereNull('hidden_at')->with(['sender', 'recipients.user']), 'creator']);

        return view('admin.messages.show', ['thread' => $thread]);
    }

    public function inspectWithReason(Request $request, MessageThread $thread): View
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $this->activityLogger->log('messaging.admin_viewed_with_reason', $request->user(), $thread, [
            'reason' => $data['reason'],
        ], $request->ip(), $request->userAgent());

        $thread->load(['messages.sender', 'creator']);

        return view('admin.messages.show', [
            'thread' => $thread,
            'inspectedWithReason' => $data['reason'],
        ]);
    }

    public function hideMessage(Request $request, Message $message): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $this->messageService->softHideMessage($message, $request->user(), $data['reason']);

        return back()->with('status', 'Message hidden with logged reason.');
    }

    public function exportThread(Request $request, MessageThread $thread): StreamedResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);

        $this->activityLogger->log('messaging.admin_exported_thread', $request->user(), $thread, [
            'reason' => $data['reason'],
        ], $request->ip(), $request->userAgent());

        $thread->load('messages.sender');

        return response()->streamDownload(function () use ($thread): void {
            echo "Thread: {$thread->public_id} | Subject: {$thread->subject}\n\n";
            foreach ($thread->messages as $msg) {
                $sender = $msg->sender?->email ?? $msg->sender_role;
                echo "[{$msg->created_at?->toIso8601String()}] {$sender} ({$msg->sender_role}):\n{$msg->body}\n\n";
            }
        }, "thread-{$thread->public_id}.txt", ['Content-Type' => 'text/plain']);
    }

    public function destroy(Request $request, MessageThread $thread): RedirectResponse
    {
        $this->messageService->deleteConversationForUser(
            thread: $thread,
            actor: $request->user(),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()->route('admin.messages.index')->with('status', 'Conversation deleted from your inbox.');
    }
}
