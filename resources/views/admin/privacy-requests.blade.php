<x-layouts.portal role="admin" active="privacy_requests" title="Privacy requests">
    <x-ui.page-header title="Data Subject Requests" subtitle="Review student access, correction, portability, and erasure/blocking requests under RA 10173." :crumbs="[['System administration', route('admin.dashboard')], ['Privacy requests', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.card>
        @if ($requests->isEmpty())
            <x-ui.empty-state icon="shield" title="No privacy requests yet" text="Submitted Data Subject Requests will appear here for DPO / Admin review." />
        @else
            <div class="space-y-4">
                @foreach ($requests as $dsr)
                    <div class="rounded-xl border border-gray-200 p-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs text-gray-500">{{ $dsr->public_id }}</span>
                                <span class="ml-2 font-semibold text-cvsu-ink">{{ $dsr->type->label() }}</span>
                                <span class="ml-2 text-xs text-gray-500">· {{ $dsr->user?->email ?? '—' }}</span>
                            </div>
                            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-700">{{ $dsr->status->label() }}</span>
                        </div>
                        <p class="mt-2 text-xs text-gray-700">{{ $dsr->details }}</p>
                        @if ($dsr->decision_note)
                            <p class="mt-2 text-xs text-cvsu-green-dark"><strong>Decision note:</strong> {{ $dsr->decision_note }}</p>
                        @endif

                        <form method="POST" action="{{ route('admin.privacy-requests.decide', $dsr) }}" class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3">
                            @csrf
                            <select name="status" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs">
                                @foreach (\App\Enums\DataSubjectRequestStatus::cases() as $st)
                                    <option value="{{ $st->value }}" @selected($dsr->status === $st)>{{ $st->label() }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="decision_note" value="{{ $dsr->decision_note }}" placeholder="Response / decision note..." class="min-w-[220px] flex-1 rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs">
                            <x-ui.button type="submit" size="sm" variant="outline">Update status</x-ui.button>
                        </form>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $requests->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.portal>
