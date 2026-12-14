<x-layouts.portal role="registrar" active="messages" title="Messages">
    <x-ui.page-header title="ID Office Inbox" subtitle="Shared student inquiry threads and group announcements." :crumbs="[['Registrar workspace', route('registrar.overview')], ['Messages', null]]">
        <x-slot:actions>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="outline" href="{{ route('registrar.messages.announcements') }}">Announcements</x-ui.button>
                <x-ui.button href="{{ route('registrar.messages.create') }}">Message student</x-ui.button>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif

    <div class="mb-4 flex flex-wrap gap-2 text-xs">
        @foreach (['' => 'All', 'open' => 'New / Open', 'answered' => 'Answered', 'closed' => 'Closed', 'assigned_to_me' => 'Assigned to me'] as $key => $label)
            <a href="{{ route('registrar.messages.index', $key ? ['filter' => $key] : []) }}"
               class="rounded-lg border px-3 py-1.5 font-semibold {{ $filter === $key ? 'border-cvsu-green bg-cvsu-green text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <x-ui.card>
        @if ($threads->isEmpty())
            <x-ui.empty-state icon="mail" title="No threads found" text="Student inquiries and direct messages will appear here." />
        @else
            <ul class="divide-y divide-gray-100 text-sm">
                @foreach ($threads as $thread)
                    @php
                        $unreadCount = (int) ($unreadCounts[$thread->id] ?? 0);
                        $initials = strtoupper(substr((string) ($thread->creator?->name ?? 'U'), 0, 1));
                    @endphp
                    <li class="-mx-5 px-5 py-4 transition hover:bg-gray-50/80 {{ $unreadCount > 0 ? 'bg-cvsu-green-50/45 border-l-4 border-cvsu-green' : '' }}">
                        <a href="{{ route('registrar.messages.show', $thread) }}" class="flex items-start justify-between gap-4">
                            <div class="flex min-w-0 items-start gap-3.5">
                                <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-cvsu-green text-xs font-bold text-white">
                                    {{ $initials }}
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($unreadCount > 0)
                                            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-cvsu-green px-1.5 text-[11px] font-bold text-white">{{ $unreadCount }}</span>
                                        @endif
                                        <span class="{{ $unreadCount > 0 ? 'font-bold text-cvsu-ink' : 'font-semibold text-gray-800' }}">{{ $thread->subject }}</span>
                                        <span class="rounded-md bg-gray-100 px-2 py-0.5 text-[11px]">{{ $thread->category->label() }}</span>
                                        <span class="rounded-md bg-cvsu-green-50 px-2 py-0.5 text-[11px] font-semibold text-cvsu-green-dark">{{ $thread->status->label() }}</span>
                                        @if ($thread->assignee)
                                            <span class="text-[11px] text-gray-500">Assigned: {{ $thread->assignee->name }}</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs {{ $unreadCount > 0 ? 'font-semibold text-gray-800' : 'text-gray-500' }}">
                                        {{ $thread->creator?->name }} ({{ $thread->creator?->student_number ?? $thread->creator?->email }}) · {{ Str::limit($thread->latestMessage?->body ?? '', 80) }}
                                    </p>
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
