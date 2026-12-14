<x-layouts.portal role="student" active="notifications" title="Notifications">
    <x-ui.page-header title="Notifications" subtitle="Email and portal updates on your ID application." :crumbs="[['Dashboard', route('student.dashboard')], ['Notifications', null]]">
        @if (($unreadCount ?? 0) > 0)
            <x-slot:actions>
                <form method="POST" action="{{ route('student.notifications.read-all') }}">
                    @csrf
                    <x-ui.button type="submit" size="sm" variant="outline">Mark all as read ({{ $unreadCount }})</x-ui.button>
                </form>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <x-ui.card>
        @if ($notifications->isEmpty())
            <x-ui.empty-state icon="bell" title="No notifications yet" text="Status updates from the Registrar will appear here once your application is reviewed." />
        @else
            <ul class="divide-y divide-gray-100 text-sm">
                @foreach ($notifications as $notification)
                    @php
                        $isUnread = $notification->read_at === null;
                        $data = $notification->data ?? [];
                    @endphp
                    <li @class([
                        'flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between',
                        'bg-cvsu-green-50/50 -mx-4 px-4 border-l-4 border-cvsu-green' => $isUnread,
                    ])>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($isUnread)
                                    <span class="h-2 w-2 rounded-full bg-cvsu-green" aria-label="Unread"></span>
                                @endif
                                <p class="font-semibold text-cvsu-ink">{{ $data['title'] ?? 'Application update' }}</p>
                                @if (! empty($data['reference_no']))
                                    <span class="rounded bg-gray-100 px-2 py-0.5 font-mono text-xs text-gray-700">{{ $data['reference_no'] }}</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-gray-600">{{ $data['summary'] ?? '' }}</p>
                            <p class="mt-1 text-[11px] text-gray-400">{{ $notification->created_at?->diffForHumans() }} · {{ $notification->created_at?->format('M j, Y · g:i A') }}</p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            @if (! empty($data['action_url']))
                                <form method="POST" action="{{ route('student.notifications.read', $notification->id) }}">
                                    @csrf
                                    <input type="hidden" name="follow" value="1">
                                    <x-ui.button type="submit" size="sm" variant="outline">Open →</x-ui.button>
                                </form>
                            @endif
                            @if ($isUnread)
                                <form method="POST" action="{{ route('student.notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-100">Mark read</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $notifications->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.portal>
