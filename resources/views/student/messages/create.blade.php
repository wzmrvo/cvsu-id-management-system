<x-layouts.portal role="student" active="messages" title="Contact the ID Office">
    <x-ui.page-header title="Contact the ID Office" subtitle="Send a direct inquiry to Registrar / ID Personnel." :crumbs="[['Dashboard', route('student.dashboard')], ['Messages', route('student.messages.index')], ['New message', null]]">
        <x-slot:actions>
            <x-ui.button variant="outline" size="sm" href="{{ route('student.messages.index') }}">← Back to Messages</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('student.messages.store') }}" class="space-y-4" x-data="{ count: {{ mb_strlen(old('body', '')) }}, max: {{ $maxChars }} }">
            @csrf
            <div>
                <label for="category" class="mb-1.5 block text-sm font-medium text-gray-700">Category *</label>
                <select id="category" name="category" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->value }}" @selected(old('category') === $cat->value)>{{ $cat->label() }}</option>
                    @endforeach
                </select>
            </div>

            @if ($applications->isNotEmpty())
                <div>
                    <label for="application_public_id" class="mb-1.5 block text-sm font-medium text-gray-700">Related ID application (optional)</label>
                    <select id="application_public_id" name="application_public_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <option value="">None</option>
                        @foreach ($applications as $app)
                            <option value="{{ $app->public_id }}">{{ $app->type->value === 'replacement' ? 'Lost ID Replacement' : 'New ID Application' }} · {{ ucwords(str_replace('_', ' ', $app->status->value)) }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <x-ui.field label="Subject *" name="subject" :value="old('subject')" maxlength="150" placeholder="e.g., Question about claiming schedule" required />

            <div>
                <div class="mb-1.5 flex items-center justify-between">
                    <label for="body" class="block text-sm font-medium text-gray-700">Message (plain text, no links) *</label>
                    <span class="text-xs text-gray-500"><span x-text="count"></span> / {{ $maxChars }}</span>
                </div>
                <textarea id="body" name="body" rows="5" maxlength="{{ $maxChars }}" required x-on:input="count = $el.value.length" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('body') }}</textarea>
            </div>

            <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                Do not send passwords or ID photos here. Read our <a href="{{ route('legal.privacy') }}" target="_blank" class="font-semibold underline">Privacy Policy</a>.
            </p>

            <div class="flex items-center gap-3">
                <x-ui.button type="submit" busy>Send message</x-ui.button>
                <a href="{{ route('student.messages.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
            </div>
        </form>
    </x-ui.card>
</x-layouts.portal>
