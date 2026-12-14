<x-layouts.portal role="student" active="messages" title="Messages">
    <x-ui.page-header title="Messages" subtitle="Direct messages with the CvSU ID Office and portal announcements." :crumbs="[['Dashboard', route('student.dashboard')], ['Messages', null]]">
        <x-slot:actions>
            <x-ui.button href="{{ route('student.messages.create') }}">Contact the ID Office</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif

    <x-ui.card>
        @if ($threads->isEmpty())
            <x-ui.empty-state icon="mail" title="No messages yet" text="Start a conversation with the CvSU ID Office if you have questions about your application or claiming schedule." />
        @else
            <ul class="divide-y divide-gray-100 text-sm">
                @foreach ($threads as $thread)
                    @php $unread = in_array($thread->id, $unreadThreadIds, true); @endphp
                    <li class="py-3.5 {{ $unread ? 'bg-cvsu-green-50/40 -mx-4 px-4 border-l-4 border-cvsu-green' : '' }}">
                        <a href="{{ route('student.messages.show', $thread) }}" class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-cvsu-ink">{{ $thread->subject }}</span>
                                    <span class="rounded bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-700">{{ $thread->category->label() }}</span>
                                    @if ($thread->kind->value === 'announcement')
                                        <span class="rounded bg-cvsu-gold/25 px-2 py-0.5 text-[11px] font-semibold text-cvsu-green-dark">Announcement</span>
                                    @else
                                        <span class="rounded bg-cvsu-green-50 px-2 py-0.5 text-[11px] font-semibold text-cvsu-green-dark">{{ $thread->status->label() }}</span>
                                    @endif
                                </div>
                                <p class="mt-1 truncate text-xs text-gray-600">{{ $thread->latestMessage?->body ?? '' }}</p>
                            </div>
                            <span class="text-xs text-gray-400">{{ $thread->last_message_at?->diffForHumans() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $threads->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.portal>
