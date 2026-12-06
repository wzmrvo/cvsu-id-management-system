@php
    $saved = request('saved');
    $initialTab = request('tab', 'accounts');
@endphp
<x-layouts.portal role="admin" active="users" title="User accounts">
<div x-data="{
        tab: '{{ $initialTab === 'approvals' ? 'approvals' : 'accounts' }}',
        q: '',
        role: 'All roles',
        pendingStaff: [],
        init() {
            const defaults = [
                { id: 'STF-2026-01', name: 'Clarissa D. Mendoza', email: 'clarissa.mendoza@cvsu.edu.ph', employee_id: 'EMP-2026-088', requested_at: 'Dec 6, 2026', status: 'pending' },
                { id: 'STF-2026-02', name: 'Jerome P. Villanueva', email: 'jerome.villanueva@cvsu.edu.ph', employee_id: 'EMP-2026-091', requested_at: 'Dec 5, 2026', status: 'pending' },
            ];
            try {
                const stored = JSON.parse(localStorage.getItem('cvsu_pending_staff') || '[]');
                this.pendingStaff = [...stored, ...defaults];
            } catch (e) {
                this.pendingStaff = defaults;
            }
        },
        decide(item, decision) {
            item.status = decision;
            this.$dispatch('toast', {
                message: decision === 'approved'
                    ? item.name + ' approved as Registrar / ID Personnel.'
                    : item.name + ' request declined.',
                type: decision === 'approved' ? 'success' : 'info'
            });
        },
        get pendingCount() {
            return this.pendingStaff.filter(i => i.status === 'pending').length;
        }
    }">
    <x-ui.page-header title="User accounts" subtitle="Manage System Administrator and Registrar / ID Personnel accounts only. Student records are managed in the Registrar workspace." :crumbs="[['System administration', '/admin'], ['User accounts', null]]">
        <x-slot:actions><x-ui.button href="{{ url('/admin/users/new') }}"><x-ui.icon name="plus" /> Add staff / admin</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @if($saved === 'updated')<x-ui.toast-on-load message="Account changes saved (prototype view · not stored)." type="info" />@endif
    @if($saved === 'created')<x-ui.toast-on-load message="Staff / Admin account created (prototype view · not stored)." type="info" />@endif

    <div class="mb-4 flex flex-wrap gap-2">
        <button type="button" x-on:click="tab = 'accounts'"
            :class="tab === 'accounts' ? 'bg-cvsu-green text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50'"
            class="rounded-lg px-4 py-2 text-sm font-medium transition">
            Admin &amp; Registrar Staff
        </button>
        <button type="button" x-on:click="tab = 'approvals'"
            :class="tab === 'approvals' ? 'bg-cvsu-green text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50'"
            class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition">
            <span>Staff Account Approvals</span>
            <span x-show="pendingCount > 0" x-text="pendingCount"
                class="rounded-full px-2 py-0.5 text-xs font-semibold"
                :class="tab === 'approvals' ? 'bg-white text-cvsu-green' : 'bg-amber-100 text-amber-800'"></span>
        </button>
    </div>

    {{-- Tab 1: Admin & Registrar Staff Accounts Only --}}
    <x-ui.card flush x-show="tab === 'accounts'">
        <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 p-4">
            <div class="relative min-w-0 flex-1"><x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
            <input type="search" x-model="q" placeholder="Search by name or CvSU email" class="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm focus:border-cvsu-green focus:outline-none focus:ring-2 focus:ring-cvsu-green/25"></div>
            <select x-model="role" class="rounded-lg border border-gray-300 px-3 py-2 text-sm" aria-label="Role filter">
                <option>All roles</option>
                <option>Registrar / ID Personnel</option>
                <option>System Administrator</option>
            </select>
        </div>
        <x-ui.table :headers="['Name / email', 'Role', 'Status', 'Last active', 'Actions']">
            @foreach([
                ['Mario L. Reyes', 'mario.reyes@cvsu.edu.ph', 'Registrar / ID Personnel', 'active', 'Today · 10:20 AM'],
                ['Andrea B. Cruz', 'andrea.cruz@cvsu.edu.ph', 'System Administrator', 'active', 'Today · 10:01 AM'],
                ['Elena S. Navarro', 'elena.navarro@cvsu.edu.ph', 'Registrar / ID Personnel', 'active', 'Yesterday · 4:15 PM'],
                ['Victor M. Castillo', 'victor.castillo@cvsu.edu.ph', 'Registrar / ID Personnel', 'inactive', 'Nov 12 · 2:10 PM'],
            ] as [$n, $e, $r, $st, $last])
                <tr class="hover:bg-gray-50" x-show="(role === 'All roles' || role === '{{ $r }}') && (q === '' || '{{ strtolower($n . ' ' . $e) }}'.includes(q.toLowerCase()))">
                    <td class="px-4 py-3"><p class="font-medium">{{ $n }}</p><p class="text-xs text-gray-500">{{ $e }}</p></td>
                    <td class="px-4 py-3 text-gray-600">{{ $r }}</td>
                    <td class="px-4 py-3"><x-ui.badge :status="$st" /></td>
                    <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $last }}</td>
                    <td class="px-4 py-3"><div class="flex gap-2"><x-ui.button size="sm" variant="outline" href="{{ url('/admin/users/edit') }}">Edit</x-ui.button>
                        <x-ui.button size="sm" variant="ghost" x-on:click="$dispatch('open-modal', 'deactivate')">{{ $st === 'active' ? 'Deactivate' : 'Activate' }}</x-ui.button></div></td>
                </tr>
            @endforeach
        </x-ui.table>
        <x-ui.pagination :from="1" :to="4" :total="8" />
    </x-ui.card>

    {{-- Tab 2: Pending Staff Account Approvals --}}
    <x-ui.card flush x-show="tab === 'approvals'" x-cloak>
        <div class="border-b border-gray-100 px-4 py-3">
            <p class="text-sm font-medium text-cvsu-ink">Registrar / ID Personnel Sign-Up Requests</p>
            <p class="text-xs text-gray-500">Staff who sign up via the registration page must be verified here before they can access the Registrar workspace.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Applicant</th>
                        <th class="px-4 py-3">Employee ID</th>
                        <th class="px-4 py-3">Requested</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    <template x-for="item in pendingStaff" :key="item.id">
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-cvsu-ink" x-text="item.name"></p>
                                <p class="text-xs text-gray-500" x-text="item.email"></p>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-600" x-text="item.employee_id"></td>
                            <td class="px-4 py-3 text-gray-600" x-text="item.requested_at"></td>
                            <td class="px-4 py-3">
                                <span x-show="item.status === 'pending'" class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">Pending approval</span>
                                <span x-show="item.status === 'approved'" class="inline-flex rounded-full bg-cvsu-green-50 px-2.5 py-0.5 text-xs font-medium text-cvsu-green">Approved</span>
                                <span x-show="item.status === 'rejected'" class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700">Declined</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex gap-2" x-show="item.status === 'pending'">
                                    <x-ui.button size="sm" x-on:click="decide(item, 'approved')">Approve</x-ui.button>
                                    <x-ui.button size="sm" variant="danger-outline" x-on:click="decide(item, 'rejected')">Decline</x-ui.button>
                                </div>
                                <span x-show="item.status !== 'pending'" class="text-xs text-gray-400">Processed</span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <x-ui.modal name="deactivate" title="Change account status?">
        <p class="text-sm text-gray-600">The user will lose or regain access to the system. This action is recorded in the activity log.</p>
        <div class="mt-6 flex justify-end gap-2">
            <x-ui.button variant="outline" x-on:click="$dispatch('close-modal')">Cancel</x-ui.button>
            <x-ui.button x-on:click="$dispatch('close-modal'); $dispatch('toast', { message: 'Prototype only · status was not changed.', type: 'info' })">Confirm</x-ui.button>
        </div>
    </x-ui.modal>
</div>
</x-layouts.portal>
