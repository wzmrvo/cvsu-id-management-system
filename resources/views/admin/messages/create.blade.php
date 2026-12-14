<x-layouts.portal role="admin" active="messages" title="Compose message">
    <x-ui.page-header title="Compose message or announcement" subtitle="Send a direct message to any CvSU account or broadcast a role announcement." :crumbs="[['System administration', route('admin.dashboard')], ['Messages', route('admin.messages.index')], ['Compose', null]]" />

    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.card class="max-w-2xl" x-data="{ mode: '{{ old('mode', 'direct') }}' }">
        <form method="POST" action="{{ route('admin.messages.store') }}" class="space-y-4">
            @csrf
            <div class="flex gap-3">
                <label class="flex items-center gap-2 text-sm font-medium">
                    <input type="radio" name="mode" value="direct" x-model="mode" class="text-cvsu-green"> Direct message
                </label>
                <label class="flex items-center gap-2 text-sm font-medium">
                    <input type="radio" name="mode" value="announcement" x-model="mode" class="text-cvsu-green"> Role announcement
                </label>
            </div>

            <div x-show="mode === 'direct'" class="space-y-4">
                <div>
                    <label for="recipient_public_id" class="mb-1.5 block text-sm font-medium text-gray-700">Select CvSU account</label>
                    <select id="recipient_public_id" name="recipient_public_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <option value="">— Or type an email address below —</option>
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->public_id }}">{{ $acc->name }} ({{ $acc->email }} · {{ $acc->role->value }})</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.field label="Or type CvSU email address ({{ $allowedDomains }})" name="typed_email" type="email" :value="old('typed_email')" placeholder="user@cvsu.edu.ph" />
            </div>

            <div x-show="mode === 'announcement'" x-cloak class="space-y-3">
                <p class="text-xs font-medium text-gray-700">Target roles:</p>
                <label class="inline-flex items-center gap-2 text-sm mr-4"><input type="checkbox" name="roles[]" value="student" checked class="rounded text-cvsu-green"> Students</label>
                <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="roles[]" value="registrar" class="rounded text-cvsu-green"> Registrar Staff</label>
                <label class="flex items-start gap-2 text-xs text-gray-700">
                    <input type="checkbox" name="contains_no_personal_data" value="1" class="mt-0.5 rounded text-cvsu-green">
                    I confirm this announcement contains no personal data (include body in email).
                </label>
                <input type="text" name="confirm_word" placeholder="Type SEND if > {{ $threshold }} recipients" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs">
            </div>

            <x-ui.field label="Subject *" name="subject" :value="old('subject')" maxlength="150" required />
            <div>
                <label for="body" class="mb-1.5 block text-sm font-medium text-gray-700">Message (plain text) *</label>
                <textarea id="body" name="body" rows="5" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('body') }}</textarea>
            </div>
            <p class="text-xs text-gray-500">Do not send passwords or ID photos here. <a href="{{ route('legal.privacy') }}" target="_blank" class="text-cvsu-green underline">Privacy Policy</a></p>

            <x-ui.button type="submit" busy>Send</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.portal>
