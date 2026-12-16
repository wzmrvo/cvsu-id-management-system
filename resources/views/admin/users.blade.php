<x-layouts.portal role="admin" active="users" title="User accounts">
<div x-data="{ tab: '{{ request('tab') === 'approvals' ? 'approvals' : 'accounts' }}' }">
    <x-ui.page-header title="User accounts" subtitle="Manage System Administrator and Registrar / ID Personnel accounts only." :crumbs="[['System administration', route('admin.dashboard')], ['User accounts', null]]">
        <x-slot:actions><x-ui.button href="{{ route('admin.users.new') }}"><x-ui.icon name="plus" /> Add staff / admin</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <div class="mb-4 flex flex-wrap gap-2">
        <button type="button" x-on:click="tab = 'accounts'"
            :class="tab === 'accounts' ? 'bg-cvsu-green text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50'"
            class="rounded-lg px-4 py-2 text-sm font-medium transition">
            Admin &amp; Registrar Staff ({{ $staff->total() }})
        </button>
        <button type="button" x-on:click="tab = 'approvals'"
            :class="tab === 'approvals' ? 'bg-cvsu-green text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50'"
            class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition">
            <span>Staff Account Approvals</span>
            @if ($pendingStaff->count() > 0)
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">{{ $pendingStaff->count() }}</span>
            @endif
        </button>
    </div>

    <x-ui.card flush x-show="tab === 'accounts'">
        <x-ui.table :headers="['Name / email', 'Role', 'Status', 'Last login', 'Actions']">
            @foreach ($staff as $member)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3"><p class="font-medium">{{ $member->name }}</p><p class="text-xs text-gray-500">{{ $member->email }}</p></td>
                    <td class="px-4 py-3 text-gray-600">{{ ucfirst($member->role->value) }}</td>
                    <td class="px-4 py-3"><x-ui.badge :status="$member->is_active ? 'active' : 'inactive'" /></td>
                    <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $member->last_login_at?->timezone('Asia/Manila')->format('M j, Y · g:i A') ?? 'Never' }}</td>
                    <td class="px-4 py-3">
                        @if ($member->id !== auth()->id())
                            <div class="flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('admin.users.toggle-active', $member) }}">
                                    @csrf
                                    <x-ui.button type="submit" size="sm" variant="outline">
                                        {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                                    </x-ui.button>
                                </form>
                                @if (! $member->is_active)
                                    <x-ui.button
                                        type="button"
                                        size="sm"
                                        variant="danger-outline"
                                        @click="$dispatch('open-confirm-delete', {
                                            title: 'Move staff account to Trash',
                                            message: 'Inactive staff account {{ $member->email }} will be moved to Trash.',
                                            actionUrl: '{{ route('admin.users.destroy', $member) }}',
                                            method: 'DELETE',
                                            permanent: false
                                        })"
                                    >Delete</x-ui.button>
                                @endif
                            </div>
                        @else
                            <span class="text-xs text-gray-400">Current session</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        <div class="p-4">{{ $staff->links() }}</div>
    </x-ui.card>

    <x-ui.card flush x-show="tab === 'approvals'" x-cloak>
        @if ($pendingStaff->isEmpty())
            <div class="p-6"><x-ui.empty-state icon="check" title="No pending staff requests" text="All Registrar / ID Personnel sign-up requests have been reviewed." /></div>
        @else
            <x-ui.table :headers="['Applicant', 'Employee ID', 'Requested', 'Action']">
                @foreach ($pendingStaff as $pending)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3"><p class="font-medium">{{ $pending->name }}</p><p class="text-xs text-gray-500">{{ $pending->email }}</p></td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $pending->employee_id ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $pending->created_at->format('M j, Y') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('admin.users.approve-staff', $pending) }}">@csrf<x-ui.button type="submit" size="sm">Approve</x-ui.button></form>
                                <form method="POST" action="{{ route('admin.users.decline-staff', $pending) }}">@csrf<x-ui.button type="submit" size="sm" variant="danger-outline">Decline</x-ui.button></form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</div>
</x-layouts.portal>
