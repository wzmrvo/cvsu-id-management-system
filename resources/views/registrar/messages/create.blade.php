<x-layouts.portal role="registrar" active="messages" title="Message student">
    <x-ui.page-header title="Message a student" subtitle="Send a direct message and email notification pointer." :crumbs="[['Registrar workspace', route('registrar.overview')], ['Messages', route('registrar.messages.index')], ['Compose', null]]" />

    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('registrar.messages.store') }}" class="space-y-4">
            @csrf
            @if ($selectedApp)
                <input type="hidden" name="application_public_id" value="{{ $selectedApp->public_id }}">
            @endif

            <div>
                <label for="recipient_public_id" class="mb-1.5 block text-sm font-medium text-gray-700">Student *</label>
                <select id="recipient_public_id" name="recipient_public_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    <option value="">Select student...</option>
                    @foreach ($students as $st)
                        <option value="{{ $st->public_id }}" @selected(($selectedStudent?->public_id ?? old('recipient_public_id')) === $st->public_id)>
                            {{ $st->name }} ({{ $st->student_number ?? $st->email }})
                        </option>
                    @endforeach
                </select>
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

            <p class="text-xs text-gray-500">Do not send passwords or ID photos here. Email notifications send only a sign-in pointer. <a href="{{ route('legal.privacy') }}" target="_blank" class="text-cvsu-green underline">Privacy Policy</a></p>

            <x-ui.button type="submit" busy>Send message</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.portal>
