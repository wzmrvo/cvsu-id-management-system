<x-layouts.portal role="student" active="messages" title="{{ $thread->subject }}">
    <x-ui.page-header :title="$thread->subject" :subtitle="$thread->category->label().' · '.$thread->status->label()" :crumbs="[['Dashboard', route('student.dashboard')], ['Messages', route('student.messages.index')], ['Thread', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <div class="max-w-3xl space-y-4">
        @foreach ($thread->messages as $msg)
            <x-ui.card>
                <div class="flex items-center justify-between text-xs text-gray-500">
                    <span class="font-semibold text-cvsu-green-dark">
                        {{ $msg->sender_id === auth()->id() ? 'You' : 'CvSU ID Office ('.ucfirst($msg->sender_role).')' }}
                    </span>
                    <span>{{ $msg->created_at?->format('M j, Y · g:i A') }}</span>
                </div>
                <p class="mt-2 whitespace-pre-line text-sm text-gray-800">{{ $msg->body }}</p>
            </x-ui.card>
        @endforeach

        @if ($canReply)
            <x-ui.card title="Reply">
                <form method="POST" action="{{ route('student.messages.reply', $thread) }}" class="space-y-3">
                    @csrf
                    <textarea name="body" rows="4" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" placeholder="Write your reply (plain text, no links)...">{{ old('body') }}</textarea>
                    <p class="text-xs text-gray-500">Do not send passwords or ID photos here. <a href="{{ route('legal.privacy') }}" target="_blank" class="text-cvsu-green underline">Privacy Policy</a></p>
                    <x-ui.button type="submit" busy>Send reply</x-ui.button>
                </form>
            </x-ui.card>
        @else
            <p class="text-xs text-gray-500">Replies are disabled for this {{ $thread->kind->value === 'announcement' ? 'announcement' : 'closed thread' }}.</p>
        @endif
    </div>
</x-layouts.portal>
