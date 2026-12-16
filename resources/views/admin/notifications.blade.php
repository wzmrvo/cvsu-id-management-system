<x-layouts.portal role="admin" active="notifications" title="Email delivery log">
    <x-ui.page-header title="Notification delivery log" subtitle="Queued, sent, failed, and bounced email deliveries (no message bodies stored)." :crumbs="[['System administration', route('admin.dashboard')], ['Email delivery', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        @foreach (['queued' => 'Queued', 'sent' => 'Sent', 'failed' => 'Failed', 'bounced' => 'Bounced'] as $key => $label)
            <x-ui.card>
                <p class="text-xs font-medium text-gray-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-bold text-cvsu-ink">{{ $counts[$key] ?? 0 }}</p>
            </x-ui.card>
        @endforeach
    </div>

    <x-ui.card>
        <form method="GET" action="{{ route('admin.notifications') }}" class="mb-5 grid gap-3 sm:grid-cols-4">
            <select name="status" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <option value="">All statuses</option>
                @foreach (['queued', 'sent', 'failed', 'bounced', 'in_app_only'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
            <input type="text" name="template" value="{{ request('template') }}" placeholder="Template (e.g. approved)" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <input type="date" name="date" value="{{ request('date') }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <x-ui.button type="submit" variant="outline" size="sm">Filter</x-ui.button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="py-2 pr-3">Recipient</th>
                        <th class="py-2 pr-3">Template</th>
                        <th class="py-2 pr-3">Channel</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 pr-3">Attempts</th>
                        <th class="py-2 pr-3">Timestamp</th>
                        <th class="py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="py-2.5 pr-3">
                                <p class="font-medium text-cvsu-ink">{{ $log->user?->email ?? '—' }}</p>
                                @if ($log->user?->email_bounced_at)
                                    <span class="text-[11px] font-semibold text-red-700">Flagged bounced</span>
                                @endif
                            </td>
                            <td class="py-2.5 pr-3 font-mono text-xs">{{ $log->template }}</td>
                            <td class="py-2.5 pr-3 text-xs">{{ $log->channel }}</td>
                            <td class="py-2.5 pr-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ match($log->status) { 'sent' => 'bg-cvsu-green-50 text-cvsu-green-dark', 'failed', 'bounced' => 'bg-red-50 text-red-700', default => 'bg-amber-50 text-amber-800' } }}">{{ $log->status }}</span>
                                @if ($log->error)
                                    <p class="mt-1 max-w-xs truncate text-[11px] text-red-600" title="{{ $log->error }}">{{ $log->error }}</p>
                                @endif
                            </td>
                            <td class="py-2.5 pr-3 text-xs">{{ $log->attempts }}</td>
                            <td class="py-2.5 pr-3 text-xs text-gray-500">{{ ($log->sent_at ?? $log->last_attempt_at ?? $log->created_at)?->format('M j, Y g:i A') }}</td>
                            <td class="py-2.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    @if (in_array($log->status, ['failed', 'queued'], true))
                                        <form method="POST" action="{{ route('admin.notifications.retry', $log) }}">
                                            @csrf
                                            <button type="submit" class="rounded border border-gray-300 px-2 py-1 text-xs font-medium hover:bg-gray-50">Retry</button>
                                        </form>
                                    @endif
                                    @if ($log->status !== 'bounced')
                                        <form method="POST" action="{{ route('admin.notifications.mark-invalid', $log) }}">
                                            @csrf
                                            <button type="submit" class="rounded border border-red-200 px-2 py-1 text-xs font-medium text-red-700 hover:bg-red-50">Mark invalid</button>
                                        </form>
                                    @endif
                                    <button
                                        type="button"
                                        @click="$dispatch('open-confirm-delete', {
                                            title: 'Move notification log to Trash',
                                            message: 'Move this delivery log entry ({{ $log->template }}) to Trash?',
                                            actionUrl: '{{ route('admin.notifications.destroy', $log) }}',
                                            method: 'DELETE',
                                            permanent: false
                                        })"
                                        class="rounded border border-gray-200 px-2 py-1 text-xs font-medium text-red-700 hover:bg-red-50"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-xs text-gray-500">No notification delivery records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $logs->links() }}</div>
    </x-ui.card>
</x-layouts.portal>
