<x-layouts.portal role="admin" active="messages" title="{{ $thread->subject }}">
    <x-ui.page-header :title="$thread->subject" :subtitle="$thread->category->label().' · '.$thread->status->label()" :crumbs="[['System administration', route('admin.dashboard')], ['Messages', route('admin.messages.index')], ['Thread', null]]" />

    @if (! empty($inspectedWithReason))
        <x-ui.alert variant="warning" class="mb-6">Audit-logged inspection reason: {{ $inspectedWithReason }}</x-ui.alert>
    @endif

    <div class="max-w-3xl space-y-4">
        @foreach ($thread->messages as $msg)
            <x-ui.card>
                <div class="flex items-center justify-between text-xs text-gray-500">
                    <span class="font-semibold text-cvsu-green-dark">{{ $msg->sender?->email ?? ucfirst($msg->sender_role) }}</span>
                    <span>{{ $msg->created_at?->format('M j, Y · g:i A') }}</span>
                </div>
                <p class="mt-2 whitespace-pre-line text-sm text-gray-800">{{ $msg->body }}</p>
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
