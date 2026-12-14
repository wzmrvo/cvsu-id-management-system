<x-layouts.portal role="admin" active="messages" title="Messages">
    <x-ui.page-header title="Admin Messaging &amp; Announcements" subtitle="Send direct messages to any {{ $allowedDomains }} address or broadcast role announcements." :crumbs="[['System administration', route('admin.dashboard')], ['Messages', null]]">
        <x-slot:actions>
            <x-ui.button href="{{ route('admin.messages.create') }}">Compose message / announcement</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Your threads">
            @if ($threads->isEmpty())
                <x-ui.empty-state icon="mail" title="No threads yet" text="Messages you send or receive will appear here." />
            @else
                <ul class="divide-y divide-gray-100 text-sm">
                    @foreach ($threads as $thread)
                        @php $unreadCount = (int) ($unreadCounts[$thread->id] ?? 0); @endphp
                        <li class="py-3 {{ $unreadCount > 0 ? 'bg-cvsu-green-50/40 -mx-4 px-4 border-l-4 border-cvsu-green' : '' }}">
                            <a href="{{ route('admin.messages.show', $thread) }}" class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    @if ($unreadCount > 0)
                                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-cvsu-green px-1.5 text-[11px] font-bold text-white">{{ $unreadCount }}</span>
                                    @endif
                                    <div>
                                        <p class="{{ $unreadCount > 0 ? 'font-bold text-cvsu-ink' : 'font-medium text-gray-800' }}">{{ $thread->subject }}</p>
                                        <p class="text-xs text-gray-500">{{ $thread->kind->value }} · {{ $thread->status->label() }}</p>
                                    </div>
                                </div>
                                <span class="text-xs text-gray-400">{{ $thread->last_message_at?->diffForHumans() }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4">{{ $threads->links() }}</div>
            @endif
        </x-ui.card>

        <x-ui.card title="Recent announcements">
            @forelse ($announcements as $ann)
                @php $annThread = $ann->message?->thread; @endphp
                <div class="border-b border-gray-100 py-2.5 text-xs last:border-0">
                    @if ($annThread)
                        <a href="{{ route('admin.messages.show', $annThread) }}" class="block rounded-lg p-1.5 -mx-1.5 transition hover:bg-cvsu-green-50/50">
                            <p class="font-semibold text-cvsu-green-dark hover:underline">{{ $annThread->subject }}</p>
                            <p class="mt-0.5 text-gray-500">Status: {{ $ann->status->value }} · Recipients: {{ $ann->sent_count }} / {{ $ann->recipient_count_at_send }}</p>
                        </a>
                    @else
                        <p class="font-semibold text-cvsu-ink">—</p>
                    @endif
                </div>
            @empty
                <p class="text-xs text-gray-500">No announcements sent yet.</p>
            @endforelse
        </x-ui.card>
    </div>
</x-layouts.portal>
