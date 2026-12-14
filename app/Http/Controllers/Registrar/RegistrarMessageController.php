<?php

namespace App\Http\Controllers\Registrar;

use App\Enums\ApprovalStatus;
use App\Enums\MessageCategory;
use App\Enums\MessageThreadKind;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Application;
use App\Models\MessageRecipient;
use App\Models\MessageThread;
use App\Models\Setting;
use App\Models\User;
use App\Services\Messaging\AnnouncementService;
use App\Services\Messaging\MessageService;
use App\Services\Messaging\RecipientResolver;
use DomainException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrarMessageController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly MessageService $messageService,
        private readonly AnnouncementService $announcementService,
        private readonly RecipientResolver $resolver,
    ) {}

    public function index(Request $request): View
    {
        $userId = $request->user()->id;
        $query = MessageThread::query()
            ->visibleTo($userId)
            ->where(function ($q) use ($userId): void {
                $q->where('kind', MessageThreadKind::Direct->value)
                    ->orWhereHas('messages.recipients', fn ($rq) => $rq->where('user_id', $userId));
            })
            ->with(['creator', 'assignee', 'latestMessage', 'application'])
            ->latest('last_message_at');

        $filter = $request->string('filter')->toString();
        if (in_array($filter, ['open', 'answered', 'closed'], true)) {
            $query->where('status', $filter);
        } elseif ($filter === 'assigned_to_me') {
            $query->where('assigned_to', $request->user()->id);
        }

        if ($category = trim($request->string('category')->toString())) {
            $query->where('category', $category);
        }

        $threads = $query->paginate(20)->withQueryString();
        $unreadCounts = MessageRecipient::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->join('messages', 'messages.id', '=', 'message_recipients.message_id')
            ->selectRaw('messages.thread_id, count(*) as total')
            ->groupBy('messages.thread_id')
            ->pluck('total', 'thread_id')
            ->all();

        return view('registrar.messages.index', [
            'threads' => $threads,
            'unreadCounts' => $unreadCounts,
            'filter' => $filter,
        ]);
    }

    public function searchUsers(Request $request): JsonResponse
    {
        $q = trim($request->string('q')->toString());

        $users = User::query()
            ->where('role', UserRole::Student->value)
            ->where('is_active', true)
            ->where('approval_status', ApprovalStatus::Approved->value)
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($sub) use ($q): void {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('student_number', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['public_id', 'name', 'email', 'student_number']);

        return response()->json(['users' => $users]);
    }

    public function create(Request $request): View
    {
        $studentPublicId = $request->string('student')->toString();
        $appPublicId = $request->string('application')->toString();

        $selectedStudent = $studentPublicId !== ''
            ? User::query()->where('public_id', $studentPublicId)->first()
            : null;
        $selectedApp = $appPublicId !== ''
            ? Application::query()->where('public_id', $appPublicId)->first()
            : null;

        $students = User::query()
            ->where('role', UserRole::Student->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(100)
            ->get(['id', 'public_id', 'name', 'email', 'student_number']);

        return view('registrar.messages.create', [
            'students' => $students,
            'selectedStudent' => $selectedStudent,
            'selectedApp' => $selectedApp,
            'categories' => array_filter(MessageCategory::cases(), fn (MessageCategory $c): bool => $c !== MessageCategory::Announcement),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recipient_public_id' => ['required', 'string'],
            'category' => ['required', 'string'],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string'],
            'application_public_id' => ['nullable', 'string'],
        ]);

        $recipient = User::query()->where('public_id', $data['recipient_public_id'])->firstOrFail();
        $application = ! empty($data['application_public_id'])
            ? Application::query()->where('public_id', $data['application_public_id'])->first()
            : null;

        try {
            $thread = $this->messageService->createDirectThread(
                sender: $request->user(),
                recipient: $recipient,
                category: MessageCategory::from($data['category']),
                rawSubject: $data['subject'],
                rawBody: $data['body'],
                application: $application,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['body' => $e->getMessage()]);
        }

        return redirect()->route('registrar.messages.show', $thread)->with('status', 'Message sent.');
    }

    public function show(Request $request, MessageThread $thread): View
    {
        $this->authorize('view', $thread);
        $this->messageService->markThreadRead($thread, $request->user());

        $thread->load(['messages' => fn ($q) => $q->whereNull('hidden_at')->with(['sender', 'recipients.user']), 'creator', 'assignee', 'application']);
        $staffMembers = User::query()
            ->where('role', UserRole::Registrar->value)
            ->where('is_active', true)
            ->where('approval_status', ApprovalStatus::Approved->value)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('registrar.messages.show', [
            'thread' => $thread,
            'staffMembers' => $staffMembers,
        ]);
    }

    public function reply(Request $request, MessageThread $thread): RedirectResponse
    {
        $this->authorize('reply', $thread);

        $data = $request->validate(['body' => ['required', 'string']]);

        try {
            $this->messageService->reply($thread, $request->user(), $data['body'], ip: $request->ip(), userAgent: $request->userAgent());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['body' => $e->getMessage()]);
        }

        return back()->with('status', 'Reply sent.');
    }

    public function updateStatus(Request $request, MessageThread $thread): RedirectResponse
    {
        $this->authorize('manage', $thread);

        $action = $request->string('action')->toString();
        if ($action === 'close') {
            $this->messageService->closeThread($thread, $request->user());

            return back()->with('status', 'Thread closed.');
        }

        if ($action === 'reopen') {
            $this->messageService->reopenThread($thread, $request->user());

            return back()->with('status', 'Thread reopened.');
        }

        if ($action === 'assign') {
            $assignee = $request->filled('assigned_to') ? User::query()->find($request->integer('assigned_to')) : null;
            $this->messageService->assignThread($thread, $assignee, $request->user());

            return back()->with('status', 'Thread assignment updated.');
        }

        return back();
    }

    public function announcements(): View
    {
        $announcements = Announcement::query()
            ->with(['message.thread', 'confirmer'])
            ->latest('id')
            ->paginate(15);

        $threshold = (int) (Setting::getValue('messaging.announcement_confirm_threshold', ['value' => 50])['value'] ?? 50);

        return view('registrar.messages.announcements', [
            'announcements' => $announcements,
            'threshold' => $threshold,
        ]);
    }

    public function previewAnnouncement(Request $request): JsonResponse
    {
        $filter = $request->only(['roles', 'program', 'year_level', 'application_status', 'slot_date', 'batch']);

        return response()->json($this->resolver->preview($filter));
    }

    public function storeAnnouncementDraft(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string'],
            'program' => ['nullable', 'string', 'max:120'],
            'year_level' => ['nullable', 'string', 'max:32'],
            'application_status' => ['nullable', 'string', 'max:32'],
            'slot_date' => ['nullable', 'date'],
            'batch' => ['nullable', 'string', 'max:16'],
        ]);

        $filter = array_filter([
            'roles' => ['student'],
            'program' => $data['program'] ?? null,
            'year_level' => $data['year_level'] ?? null,
            'application_status' => $data['application_status'] ?? null,
            'slot_date' => $data['slot_date'] ?? null,
            'batch' => $data['batch'] ?? null,
        ]);

        try {
            $announcement = $this->announcementService->createDraft($request->user(), $data['subject'], $data['body'], $filter);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['body' => $e->getMessage()]);
        }

        return back()->with('draft_announcement', $announcement->public_id)->with('status', 'Announcement draft created. Review recipient count and confirm below to send.');
    }

    public function confirmAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        $data = $request->validate([
            'contains_no_personal_data' => ['nullable', 'boolean'],
            'confirm_word' => ['nullable', 'string', 'max:16'],
        ]);

        try {
            $this->announcementService->confirmAndQueue(
                announcement: $announcement,
                actor: $request->user(),
                containsNoPersonalData: (bool) ($data['contains_no_personal_data'] ?? false),
                confirmWord: $data['confirm_word'] ?? null,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (DomainException $e) {
            return back()->withErrors(['confirm' => $e->getMessage()]);
        }

        return back()->with('status', 'Announcement queued for delivery.');
    }

    public function cancelAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        try {
            $this->announcementService->cancel($announcement, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return back()->with('status', 'Announcement cancelled.');
    }

    public function destroy(Request $request, MessageThread $thread): RedirectResponse
    {
        $this->authorize('view', $thread);

        $this->messageService->deleteConversationForUser(
            thread: $thread,
            actor: $request->user(),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()->route('registrar.messages.index')->with('status', 'Conversation deleted from your inbox.');
    }
}
