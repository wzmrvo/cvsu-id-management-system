<x-layouts.public title="Consent Acknowledgment Required">
    <div class="mx-auto max-w-xl rounded-2xl border border-gray-200 bg-white p-6 shadow-xs sm:p-8">
        <h1 class="text-xl font-bold text-cvsu-ink">Updated Policy / Acknowledgment Required</h1>
        <p class="mt-2 text-sm text-gray-600">
            Before continuing, please review and confirm the acknowledgment below.
        </p>

        @if ($errors->any())
            <x-ui.alert variant="danger" class="mt-4">{{ $errors->first() }}</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('legal.reconsent.store') }}" class="mt-5 space-y-4">
            @csrf
            <input type="hidden" name="purpose" value="{{ $purpose->value }}">
            <input type="hidden" name="legal_document_id" value="{{ $document?->id }}">

            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm">
                <p class="font-semibold text-cvsu-green-dark">{{ $purpose->label() }}</p>
                <p class="mt-1 text-xs text-gray-600">{{ $purpose->tooltipText() }}</p>
                @if ($document)
                    <p class="mt-2 text-xs">
                        <a href="{{ route($document->type->routeName()) }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-cvsu-green hover:underline">
                            Read {{ $document->title }} (v{{ $document->version }}) ↗
                        </a>
                    </p>
                @endif
            </div>

            <label class="flex items-start gap-2.5 text-sm">
                <input type="checkbox" name="consent_accepted" value="1" required class="mt-0.5 h-4 w-4 rounded border-gray-300 text-cvsu-green">
                <span class="text-xs text-gray-800">{{ $purpose->checkboxText() }}</span>
            </label>

            <x-ui.button type="submit" class="w-full justify-center">Confirm &amp; continue</x-ui.button>
        </form>
    </div>
</x-layouts.public>
