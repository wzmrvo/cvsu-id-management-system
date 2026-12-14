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
                    <li class="py-3.5">
                        <a href="{{ route('registrar.messages.show', $thread) }}" class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-cvsu-ink">{{ $thread->subject }}</span>
                                    <span class="rounded bg-gray-100 px-2 py-0.5 text-[11px]">{{ $thread->category->label() }}</span>
                                    <span class="rounded bg-cvsu-green-50 px-2 py-0.5 text-[11px] font-semibold text-cvsu-green-dark">{{ $thread->status->label() }}</span>
                                    @if ($thread->assignee)
                                        <span class="text-[11px] text-gray-500">Assigned: {{ $thread->assignee->name }}</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs text-gray-500">{{ $thread->creator?->name }} ({{ $thread->creator?->student_number ?? $thread->creator?->email }})</p>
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
