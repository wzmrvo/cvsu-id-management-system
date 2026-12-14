<x-layouts.portal role="admin" active="messages" title="{{ $thread->subject }}">
    <x-ui.page-header :title="$thread->subject" :subtitle="$thread->category->label().' · '.$thread->status->label()" :crumbs="[['System administration', route('admin.dashboard')], ['Messages', route('admin.messages.index')], ['Thread', null]]">
        <x-slot:actions>
            <x-ui.button variant="outline" size="sm" href="{{ route('admin.messages.index') }}">← Back to Messages</x-ui.button>
            <x-ui.delete-conversation-modal :action="route('admin.messages.destroy', $thread)" />
        </x-slot:actions>
    </x-ui.page-header>

    @if (! empty($inspectedWithReason))
        <x-ui.alert variant="warning" class="mb-6">Audit-logged inspection reason: {{ $inspectedWithReason }}</x-ui.alert>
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
                        <span class="font-semibold text-cvsu-green-dark">{{ $msg->sender?->email ?? ucfirst($msg->sender_role) }}</span>
                        <span>{{ $msg->created_at?->format('M j, Y · g:i A') }}</span>
                    </div>
                @endif
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-800">{{ $msg->body }}</p>
                @if ($thread->kind->value === 'announcement')
                    <p class="mt-3 border-t border-gray-100 pt-2.5 text-[11px] font-medium text-cvsu-green">
                        ✓ Broadcast delivered to {{ $msg->recipients->count() }} recipient(s)
                    </p>
                @elseif ($msg->sender_id === auth()->id())
                    @php $rec = $msg->recipients->where('user_id', '!=', auth()->id())->first(); @endphp
                    <p class="mt-2 text-[11px] {{ $msg->email_status->value === 'failed' ? 'text-amber-700 font-medium' : 'text-cvsu-green font-medium' }}">
                        @if ($msg->email_status->value === 'sent' || $rec?->emailed_at)
                            ✓ Delivered to {{ $rec?->recipient_email ?? 'CvSU email' }} ({{ ($rec?->emailed_at ?? $msg->created_at)?->format('M j, g:i A') }})
                        @elseif ($msg->email_status->value === 'failed')
                            Delivered in-app (Email delivery failed)
                        @elseif ($msg->email_status->value === 'queued')
                            ✓ Delivered in-app · Email queued to {{ $rec?->recipient_email ?? 'CvSU email' }}
                        @else
                            ✓ Delivered
                        @endif
                    </p>
                @endif
            </x-ui.card>
        @endforeach

        <x-ui.card title="Export thread (logged)">
            <form method="POST" action="{{ route('admin.messages.export', $thread) }}" class="flex flex-wrap gap-2">
                @csrf
                <input type="text" name="reason" required minlength="5" placeholder="Logged reason for export..." class="flex-1 rounded-lg border border-gray-300 px-3 py-1.5 text-xs">
                <x-ui.button type="submit" size="sm" variant="outline">Export .txt</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.portal>
