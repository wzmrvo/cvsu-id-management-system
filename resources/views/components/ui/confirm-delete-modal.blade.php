<div
    x-data="{
        isOpen: false,
        title: 'Confirm deletion',
        message: '',
        actionUrl: '',
        method: 'DELETE',
        permanent: false,
        countdown: 6,
        timer: null,
        open(detail) {
            this.title = detail.title || 'Confirm deletion';
            this.message = detail.message || '';
            this.actionUrl = detail.actionUrl || '';
            this.method = detail.method || 'DELETE';
            this.permanent = Boolean(detail.permanent);
            this.countdown = 6;
            this.isOpen = true;
            if (this.timer) clearInterval(this.timer);
            this.timer = setInterval(() => {
                if (this.countdown > 0) {
                    this.countdown--;
                } else {
                    clearInterval(this.timer);
                }
            }, 1000);
        },
        close() {
            this.isOpen = false;
            if (this.timer) clearInterval(this.timer);
        }
    }"
    @open-confirm-delete.window="open($event.detail)"
    @keydown.escape.window="if (isOpen) close()"
    x-show="isOpen"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 p-4 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-labelledby="confirm-delete-title"
>
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl ring-1 ring-gray-200" @click.stop>
        <div class="flex items-start justify-between gap-3">
            <h2 id="confirm-delete-title" class="text-base font-bold text-gray-900" x-text="title"></h2>
            <button type="button" @click="close()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600" aria-label="Close">✕</button>
        </div>

        <p class="mt-2 text-sm text-gray-600" x-text="message"></p>

        <div class="mt-4 rounded-xl border px-3.5 py-2.5 text-xs"
             :class="permanent ? 'border-red-200 bg-red-50 text-red-900' : 'border-amber-200 bg-amber-50 text-amber-900'">
            <template x-if="permanent">
                <span><strong>Warning:</strong> This action is irreversible and cannot be undone.</span>
            </template>
            <template x-if="!permanent">
                <span><strong>Trash notice:</strong> This item will be moved to Trash, where it can be restored or permanently deleted later.</span>
            </template>
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <button type="button" @click="close()" class="min-h-[40px] rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                Cancel
            </button>
            <form method="POST" :action="actionUrl">
                @csrf
                <template x-if="method !== 'POST'">
                    <input type="hidden" name="_method" :value="method">
                </template>
                <button
                    type="submit"
                    :disabled="countdown > 0"
                    class="min-h-[40px] rounded-lg px-4 py-2 text-xs font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-50"
                    :class="permanent ? 'bg-red-700 hover:bg-red-800' : 'bg-red-600 hover:bg-red-700'"
                >
                    <span x-show="countdown > 0" x-text="`Please wait ${countdown}s…`"></span>
                    <span x-show="countdown === 0" x-text="permanent ? 'Delete permanently' : 'Move to Trash'"></span>
                </button>
            </form>
        </div>
    </div>
</div>
