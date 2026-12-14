<x-layouts.portal role="admin" active="messages" title="Compose message">
    <x-ui.page-header title="Compose message or announcement" subtitle="Send a direct message to any CvSU account or broadcast a role announcement." :crumbs="[['System administration', route('admin.dashboard')], ['Messages', route('admin.messages.index')], ['Compose', null]]">
        <x-slot:actions>
            <x-ui.button variant="outline" size="sm" href="{{ route('admin.messages.index') }}">← Back to Messages</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.card class="max-w-2xl" x-data="{
        mode: '{{ old('mode', 'direct') }}',
        query: '',
        results: [],
        selectedId: '{{ old('recipient_public_id', '') }}',
        selectedLabel: '',
        async search() {
            const res = await fetch('{{ route('admin.messages.users.search') }}?q=' + encodeURIComponent(this.query));
            const data = await res.json();
            this.results = data.users || [];
        },
        pick(u) {
            this.selectedId = u.public_id;
            this.selectedLabel = u.name + ' (' + u.email + ' · ' + u.role + ')';
            this.results = [];
            this.query = '';
        },
        clear() {
            this.selectedId = '';
            this.selectedLabel = '';
        }
    }">
        <form method="POST" action="{{ route('admin.messages.store') }}" class="space-y-4">
            @csrf
            <div class="flex gap-4">
                <label class="flex items-center gap-2 text-sm font-medium">
                    <input type="radio" name="mode" value="direct" x-model="mode" class="text-cvsu-green"> Direct message
                </label>
                <label class="flex items-center gap-2 text-sm font-medium">
                    <input type="radio" name="mode" value="announcement" x-model="mode" class="text-cvsu-green"> Role announcement
                </label>
            </div>

            <div x-show="mode === 'direct'" class="space-y-4">
                <input type="hidden" name="recipient_public_id" x-bind:value="selectedId">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700">Search CvSU account</label>
                    <div x-show="selectedId" x-cloak class="mb-2 flex items-center justify-between rounded-lg border border-cvsu-green/30 bg-cvsu-green-50 px-3 py-2 text-sm">
                        <span class="font-medium text-cvsu-green-dark" x-text="selectedLabel"></span>
                        <button type="button" x-on:click="clear()" class="text-xs font-semibold text-red-700 hover:underline">Change</button>
                    </div>
                    <div x-show="!selectedId">
                        <input type="search" x-model="query" x-on:input.debounce.250ms="search()" x-on:focus="if (!results.length) search()"
                               placeholder="Search by name, student/employee ID, or @cvsu.edu.ph..."
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-cvsu-green focus:ring-2 focus:ring-cvsu-green/20">
                        <div x-show="results.length > 0" x-cloak class="mt-1 max-h-56 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                            <template x-for="u in results" :key="u.public_id">
                                <button type="button" x-on:click="pick(u)" class="flex w-full items-center justify-between px-3 py-2 text-left text-xs hover:bg-cvsu-green-50">
                                    <span class="font-semibold text-cvsu-ink" x-text="u.name"></span>
                                    <span class="text-gray-500" x-text="u.email + ' · ' + u.role"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
                <div x-show="!selectedId">
                    <x-ui.field label="Or enter CvSU email address ({{ $allowedDomains }})" name="typed_email" type="email" :value="old('typed_email')" placeholder="user@cvsu.edu.ph" />
                </div>
            </div>

            <div x-show="mode === 'announcement'" x-cloak class="space-y-3 rounded-xl border border-gray-200 bg-gray-50/70 p-4">
                <p class="text-xs font-semibold text-gray-700">Target roles</p>
                <div class="flex flex-wrap gap-4">
                    <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="roles[]" value="student" checked class="rounded text-cvsu-green"> Students</label>
                    <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="roles[]" value="registrar" class="rounded text-cvsu-green"> Registrar Staff</label>
                </div>
                <label class="flex items-start gap-2 text-xs text-gray-700">
                    <input type="checkbox" name="contains_no_personal_data" value="1" class="mt-0.5 rounded text-cvsu-green">
                    I confirm this announcement contains no personal data (include body in email).
                </label>
                <input type="text" name="confirm_word" placeholder="Type SEND if > {{ $threshold }} recipients" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs">
            </div>

            <x-ui.field label="Subject *" name="subject" :value="old('subject')" maxlength="150" required />
            <div>
                <label for="body" class="mb-1.5 block text-sm font-medium text-gray-700">Message (plain text) *</label>
                <textarea id="body" name="body" rows="5" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('body') }}</textarea>
            </div>
            <p class="text-xs text-gray-500">Do not send passwords or ID photos here. <a href="{{ route('legal.privacy') }}" target="_blank" class="text-cvsu-green underline">Privacy Policy</a></p>

            <div class="flex items-center gap-3">
                <x-ui.button type="submit" busy>Send</x-ui.button>
                <a href="{{ route('admin.messages.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
            </div>
        </form>
    </x-ui.card>
</x-layouts.portal>
