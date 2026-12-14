<x-layouts.public :title="$document->title">
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-xs sm:p-8 print:border-0 print:shadow-none">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-100 pb-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-cvsu-green">Version {{ $document->version }} · {{ $document->is_current ? 'Current' : 'Archived' }}</p>
                <h1 class="mt-1 text-2xl font-bold text-cvsu-ink">{{ $document->title }}</h1>
                <p class="mt-1 text-xs text-gray-500">
                    Effective: {{ $document->effective_at?->format('F j, Y') ?? $document->created_at?->format('F j, Y') }}
                    · Last updated: {{ $document->created_at?->format('F j, Y') }}
                </p>
            </div>
            <button type="button" onclick="window.print()" class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 print:hidden">
                Print page
            </button>
        </div>

        <div class="mt-5 rounded-xl border border-cvsu-green/20 bg-cvsu-green-50/70 p-4 text-sm text-cvsu-green-dark">
            <p class="font-semibold">{{ $document->summary }}</p>
        </div>

        <article class="prose prose-sm mt-6 max-w-none text-gray-800 prose-headings:text-cvsu-green-dark prose-a:text-cvsu-green">
            {!! $renderedBody !!}
        </article>

        @if ($versions->count() > 1)
            <div class="mt-8 border-t border-gray-100 pt-5 print:hidden">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Previous versions</p>
                <ul class="mt-2 flex flex-wrap gap-2 text-xs">
                    @foreach ($versions as $ver)
                        <li>
                            <a href="{{ route('legal.version', ['type' => $document->type->value, 'version' => $ver->version]) }}"
                               class="inline-flex items-center rounded-lg border px-2.5 py-1 {{ $ver->version === $document->version ? 'border-cvsu-green bg-cvsu-green-50 font-semibold text-cvsu-green-dark' : 'border-gray-200 text-gray-600 hover:bg-gray-50' }}">
                                v{{ $ver->version }} {{ $ver->is_current ? '(Current)' : '' }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</x-layouts.public>
