<x-layouts.portal role="student" active="messages" title="{{ $thread->subject }}">
    <x-ui.page-header :title="$thread->subject" :subtitle="$thread->category->label().' · '.$thread->status->label()" :crumbs="[['Dashboard', route('student.dashboard')], ['Messages', route('student.messages.index')], ['Thread', null]]">
        <x-slot:actions>
            <x-ui.button variant="outline" size="sm" href="{{ route('student.messages.index') }}">← Back to Messages</x-ui.button>
            <x-ui.delete-conversation-modal :action="route('student.messages.destroy', $thread)" />
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <div class="max-w-3xl space-y-4">
        @foreach ($thread->messages as $msg)
            <x-ui.card>
                @if ($thread->kind->value === 'announcement')
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-cvsu-green">Cavite State University · Official Announcement</p>
                            <p class="text-sm font-bold text-cvsu-ink">{{ $thread->subject }}</p>
                        </div>
                        <span class="text-xs text-gray-500">{{ $msg->created_at?->format('M j, Y · g:i A') }}</span>
                    </div>
                @else
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span class="font-semibold text-cvsu-green-dark">
                            {{ $msg->sender_id === auth()->id() ? 'You' : 'CvSU ID Office ('.ucfirst($msg->sender_role).')' }}
                        </span>
                        <span>{{ $msg->created_at?->format('M j, Y · g:i A') }}</span>
                    </div>
                @endif
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-800">{{ $msg->body }}</p>
                @if ($thread->kind->value === 'announcement')
                    <p class="mt-3 border-t border-gray-100 pt-2.5 text-[11px] text-gray-500">
                        Office of the University Registrar – ID Processing Desk · Cavite State University
                    </p>
                @elseif ($msg->sender_id === auth()->id())
                    @php $rec = $msg->recipients->where('user_id', '!=', auth()->id())->first(); @endphp
                    <p class="mt-2 text-[11px] {{ $msg->email_status->value === 'failed' ? 'text-amber-700 font-medium' : 'text-cvsu-green font-medium' }}">
                        @if ($msg->email_status->value === 'sent' || $rec?->emailed_at)
                            ✓ Delivered (In-App &amp; Email · {{ ($rec?->emailed_at ?? $msg->created_at)?->format('M j, g:i A') }})
                        @elseif ($msg->email_status->value === 'failed')
                            Delivered in-app (Email failed)
                        @elseif ($msg->email_status->value === 'queued')
                            ✓ Delivered in-app · Email queued
                        @else
                            ✓ Delivered
                        @endif
                    </p>
                @endif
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
