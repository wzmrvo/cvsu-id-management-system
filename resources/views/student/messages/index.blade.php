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
                    @php
                        $unreadCount = (int) ($unreadCounts[$thread->id] ?? 0);
                        $isAnn = $thread->kind->value === 'announcement';
                    @endphp
                    <li class="-mx-5 px-5 py-4 transition hover:bg-gray-50/80 {{ $unreadCount > 0 ? 'bg-cvsu-green-50/45 border-l-4 border-cvsu-green' : '' }}">
                        <a href="{{ route('student.messages.show', $thread) }}" class="flex items-start justify-between gap-4">
                            <div class="flex min-w-0 items-start gap-3.5">
                                <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $isAnn ? 'bg-cvsu-gold/25 text-cvsu-green-dark' : 'bg-cvsu-green-50 text-cvsu-green-dark' }}">
                                    {{ $isAnn ? '★' : 'ID' }}
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($unreadCount > 0)
                                            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-cvsu-green px-1.5 text-[11px] font-bold text-white">{{ $unreadCount }}</span>
                                        @endif
                                        <span class="{{ $unreadCount > 0 ? 'font-bold text-cvsu-ink' : 'font-semibold text-gray-800' }}">{{ $thread->subject }}</span>
                                        <span class="rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600">{{ $thread->category->label() }}</span>
                                        @if ($isAnn)
                                            <span class="rounded-md bg-cvsu-gold/20 px-2 py-0.5 text-[11px] font-semibold text-cvsu-green-dark">Official Announcement</span>
                                        @else
                                            <span class="rounded-md bg-cvsu-green-50 px-2 py-0.5 text-[11px] font-semibold text-cvsu-green-dark">{{ $thread->status->label() }}</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 truncate text-xs {{ $unreadCount > 0 ? 'font-semibold text-gray-900' : 'text-gray-500' }}">{{ $thread->latestMessage?->body ?? '' }}</p>
                                </div>
                            </div>
                            <span class="shrink-0 text-xs text-gray-400">{{ $thread->last_message_at?->diffForHumans() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $threads->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.portal>
