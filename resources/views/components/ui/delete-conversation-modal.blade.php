@props(['action'])
<div x-data="{ open: false }" class="inline-block">
    <button
        type="button"
        @click="open = true"
        class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50"
    >
        Delete conversation
    </button>

    <div
        x-show="open"
        x-cloak
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-conv-title"
    >
        <div @click.outside="open = false" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-xl">
            <h2 id="delete-conv-title" class="text-base font-semibold text-cvsu-ink">Delete conversation?</h2>
            <p class="mt-2 text-sm text-gray-600">
                This removes the conversation from your inbox. Audit records remain protected, and this action is logged.
            </p>
            <div class="mt-5 flex flex-wrap justify-end gap-2">
                <button type="button" @click="open = false" class="min-h-[40px] rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <form method="POST" action="{{ $action }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="min-h-[40px] rounded-lg bg-red-700 px-4 py-2 text-xs font-semibold text-white hover:bg-red-800">
                        Yes, delete conversation
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
