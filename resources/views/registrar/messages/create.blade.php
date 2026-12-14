<x-layouts.portal role="registrar" active="messages" title="Message student">
    <x-ui.page-header title="Message a student" subtitle="Search by name, student number, or @cvsu.edu.ph email." :crumbs="[['Registrar workspace', route('registrar.overview')], ['Messages', route('registrar.messages.index')], ['Compose', null]]">
        <x-slot:actions>
            <x-ui.button variant="outline" size="sm" href="{{ route('registrar.messages.index') }}">← Back to Inbox</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('registrar.messages.store') }}" class="space-y-4"
              x-data="{
                  query: '',
                  results: [],
                  loading: false,
                  selectedId: '{{ $selectedStudent?->public_id ?? old('recipient_public_id', '') }}',
                  selectedLabel: '{{ $selectedStudent ? addslashes($selectedStudent->name.' ('.($selectedStudent->student_number ?? $selectedStudent->email).')') : '' }}',
                  async search() {
                      this.loading = true;
                      const res = await fetch('{{ route('registrar.messages.users.search') }}?q=' + encodeURIComponent(this.query));
                      const data = await res.json();
                      this.results = data.users || [];
                      this.loading = false;
                  },
                  pick(u) {
                      this.selectedId = u.public_id;
                      this.selectedLabel = u.name + ' (' + (u.student_number || u.email) + ')';
                      this.results = [];
                      this.query = '';
                  },
                  clear() {
                      this.selectedId = '';
                      this.selectedLabel = '';
                  }
              }">
            @csrf
            @if ($selectedApp)
                <input type="hidden" name="application_public_id" value="{{ $selectedApp->public_id }}">
            @endif
            <input type="hidden" name="recipient_public_id" x-bind:value="selectedId" required>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700">Student *</label>
                <div x-show="selectedId" x-cloak class="mb-2 flex items-center justify-between rounded-lg border border-cvsu-green/30 bg-cvsu-green-50 px-3 py-2 text-sm">
                    <span class="font-medium text-cvsu-green-dark" x-text="selectedLabel"></span>
                    <button type="button" x-on:click="clear()" class="text-xs font-semibold text-red-700 hover:underline">Change</button>
                </div>

                <div x-show="!selectedId" class="relative">
                    <input type="search" x-model="query" x-on:input.debounce.250ms="search()" x-on:focus="if (!results.length) search()"
                           placeholder="Search student name, student number, or @cvsu.edu.ph..."
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-cvsu-green focus:ring-2 focus:ring-cvsu-green/20">
                    <div x-show="results.length > 0" x-cloak class="mt-1 max-h-56 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                        <template x-for="u in results" :key="u.public_id">
                            <button type="button" x-on:click="pick(u)" class="flex w-full items-center justify-between px-3 py-2 text-left text-xs hover:bg-cvsu-green-50">
                                <span class="font-semibold text-cvsu-ink" x-text="u.name"></span>
                                <span class="font-mono text-gray-500" x-text="u.student_number || u.email"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <div>
                <label for="category" class="mb-1.5 block text-sm font-medium text-gray-700">Category *</label>
                <select id="category" name="category" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                    @endforeach
                </select>
            </div>

            <x-ui.field label="Subject *" name="subject" :value="old('subject')" maxlength="150" required />

            <div>
                <label for="body" class="mb-1.5 block text-sm font-medium text-gray-700">Message (plain text) *</label>
                <textarea id="body" name="body" rows="5" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('body') }}</textarea>
            </div>

            <p class="text-xs text-gray-500">Do not send passwords or ID photos here. <a href="{{ route('legal.privacy') }}" target="_blank" class="text-cvsu-green underline">Privacy Policy</a></p>

            <div class="flex items-center gap-3">
                <x-ui.button type="submit" busy>Send message</x-ui.button>
                <a href="{{ route('registrar.messages.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
            </div>
        </form>
    </x-ui.card>
</x-layouts.portal>
