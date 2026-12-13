<x-layouts.portal role="admin" active="users" title="Add staff or admin account">
    <x-ui.page-header title="Add staff or admin account" subtitle="Create an authorized Registrar / ID Personnel or System Administrator account."
        :crumbs="[['System administration', route('admin.dashboard')], ['User accounts', route('admin.users')], ['Add account', null]]" />

    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
            @csrf
            <x-ui.field label="Full name *" name="name" value="{{ old('name') }}" required />
            <x-ui.field label="CvSU email address *" name="email" type="email" value="{{ old('email') }}" required />
            <div>
                <label for="staff-role" class="mb-1.5 block text-sm font-medium text-gray-700">Role *</label>
                <select id="staff-role" name="role" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                    <option value="registrar">Registrar / ID Personnel</option>
                    <option value="admin">System Administrator</option>
                </select>
            </div>
            <x-ui.field label="Temporary password *" name="password" type="password" hint="At least 8 characters." required />
            <div class="flex justify-between gap-3 pt-2">
                <x-ui.button variant="outline" href="{{ route('admin.users') }}">Cancel</x-ui.button>
                <x-ui.button type="submit" busy>Create account</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.portal>
