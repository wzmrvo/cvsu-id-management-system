<?php

namespace App\Http\Controllers\Student;

use App\Enums\MessageCategory;
use App\Enums\MessageThreadKind;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\MessageRecipient;
use App\Models\MessageThread;
use App\Models\Setting;
use App\Services\Messaging\MessageService;
use DomainException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentMessageController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly MessageService $messageService) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $threads = MessageThread::query()
            ->visibleTo($user->id)
            ->where(function ($q) use ($user): void {
                $q->where('created_by', $user->id)
                    ->orWhereHas('messages.recipients', fn ($rq) => $rq->where('user_id', $user->id));
            })
            ->with(['latestMessage', 'application'])
            ->latest('last_message_at')
            ->paginate(15);

        $unreadCounts = MessageRecipient::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->join('messages', 'messages.id', '=', 'message_recipients.message_id')
            ->selectRaw('messages.thread_id, count(*) as total')
            ->groupBy('messages.thread_id')
            ->pluck('total', 'thread_id')
            ->all();

        return view('student.messages.index', [
            'threads' => $threads,
            'unreadCounts' => $unreadCounts,
        ]);
    }

    public function create(Request $request): View
    {
        $applications = Application::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get(['id', 'public_id', 'type', 'status']);

        $maxChars = (int) (Setting::getValue('messaging.max_body_chars', ['value' => 2000])['value'] ?? 2000);

        return view('student.messages.create', [
            'applications' => $applications,
            'maxChars' => $maxChars,
            'categories' => array_filter(MessageCategory::cases(), fn (MessageCategory $c): bool => $c !== MessageCategory::Announcement),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string'],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string'],
            'application_public_id' => ['nullable', 'string'],
        ]);

        $category = MessageCategory::from($data['category']);
        if ($category === MessageCategory::Announcement) {
            abort(403);
        }

        $application = ! empty($data['application_public_id'])
            ? Application::query()->where('public_id', $data['application_public_id'])->where('user_id', $request->user()->id)->first()
            : null;

        try {
            $thread = $this->messageService->createDirectThread(
                sender: $request->user(),
                recipient: null,
                category: $category,
                rawSubject: $data['subject'],
                rawBody: $data['body'],
                application: $application,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['body' => $e->getMessage()]);
        }

        return redirect()->route('student.messages.show', $thread)->with('status', 'Message sent to the CvSU ID Office.');
    }

    public function show(Request $request, MessageThread $thread): View
    {
        $this->authorize('view', $thread);
        $this->messageService->markThreadRead($thread, $request->user());

        $thread->load(['messages' => fn ($q) => $q->whereNull('hidden_at')->with(['sender', 'recipients']), 'application']);

        return view('student.messages.show', [
            'thread' => $thread,
            'canReply' => $thread->kind !== MessageThreadKind::Announcement && $thread->status->value !== 'closed',
        ]);
    }

    public function reply(Request $request, MessageThread $thread): RedirectResponse
    {
        $this->authorize('reply', $thread);

        $data = $request->validate([
            'body' => ['required', 'string'],
        ]);

        try {
            $this->messageService->reply(
                thread: $thread,
                sender: $request->user(),
                rawBody: $data['body'],
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['body' => $e->getMessage()]);
        }

        return back()->with('status', 'Reply sent.');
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

        return redirect()->route('student.messages.index')->with('status', 'Conversation deleted from your inbox.');
    }
}
