<x-layouts.portal role="student" active="notifications" title="Notifications">
    <x-ui.page-header title="Notifications" subtitle="Email and portal updates on your ID application." :crumbs="[['Dashboard', route('student.dashboard')], ['Notifications', null]]" />

    <x-ui.card>
        @if ($logs->isEmpty())
            <x-ui.empty-state icon="bell" title="No notifications yet" text="Status updates from the Registrar will appear here once your application is reviewed." />
        @else
            <ul class="divide-y divide-gray-100 text-sm">
                @foreach ($logs as $log)
                    <li class="flex items-center justify-between gap-4 py-3">
                        <div>
                            <p class="font-medium text-cvsu-ink">{{ ucwords(str_replace('_', ' ', $log->template)) }}</p>
                            <p class="text-xs text-gray-500">Channel: {{ strtoupper($log->channel) }} · Status: {{ $log->status }}</p>
                        </div>
                        <span class="text-xs text-gray-400">{{ $log->sent_at?->format('M j, Y · g:i A') ?? $log->created_at->format('M j, Y') }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $logs->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.portal>
