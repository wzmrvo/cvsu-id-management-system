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
                        <li class="py-3">
                            <a href="{{ route('admin.messages.show', $thread) }}" class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-cvsu-ink">{{ $thread->subject }}</p>
                                    <p class="text-xs text-gray-500">{{ $thread->kind->value }} · {{ $thread->status->label() }}</p>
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
                <div class="border-b border-gray-100 py-2.5 text-xs last:border-0">
                    <p class="font-semibold text-cvsu-ink">{{ $ann->message?->thread?->subject }}</p>
                    <p class="text-gray-500">Status: {{ $ann->status->value }} · Sent: {{ $ann->sent_count }} / {{ $ann->recipient_count_at_send }}</p>
                </div>
            @empty
                <p class="text-xs text-gray-500">No announcements sent yet.</p>
            @endforelse
        </x-ui.card>
    </div>
</x-layouts.portal>
