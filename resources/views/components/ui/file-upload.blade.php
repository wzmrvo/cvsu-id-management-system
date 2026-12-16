@props([
    'name',
    'label',
    'hint' => '',
    'accept' => '',
])

<div
    x-data="{
        fileName: '',
        fileSize: '',
        previewUrl: null,
        onChange(e) {
            const file = e.target.files && e.target.files[0];
            if (!file) {
                this.clear();
                return;
            }
            this.fileName = file.name;
            this.fileSize = file.size >= 1048576
                ? (file.size / 1048576).toFixed(2) + ' MB'
                : Math.max(1, Math.round(file.size / 1024)) + ' KB';
            if (file.type && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (ev) => { this.previewUrl = ev.target.result; };
                reader.readAsDataURL(file);
            } else {
                this.previewUrl = null;
            }
        },
        clear() {
            this.fileName = '';
            this.fileSize = '';
            this.previewUrl = null;
            if (this.$refs.input) this.$refs.input.value = '';
        }
    }"
    class="space-y-1.5"
>
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <label class="block text-sm font-medium text-gray-800">{{ $label }}</label>
        @if ($hint)
            <span class="text-xs text-gray-500">{{ $hint }}</span>
        @endif
    </div>

    <label
        class="flex min-h-[56px] cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed px-4 py-3 transition"
        :class="fileName ? 'border-cvsu-green bg-cvsu-green-50/50' : 'border-gray-300 bg-gray-50 hover:border-cvsu-green/60 hover:bg-white'"
    >
        <input
            x-ref="input"
            type="file"
            name="{{ $name }}"
            accept="{{ $accept }}"
            @change="onChange($event)"
            class="sr-only"
        />

        <template x-if="previewUrl">
            <img :src="previewUrl" alt="Selected preview" class="h-12 w-12 shrink-0 rounded-lg border border-gray-200 object-cover bg-white" />
        </template>

        <template x-if="!previewUrl">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg"
                 :class="fileName ? 'bg-cvsu-green text-white' : 'bg-white text-gray-500 ring-1 ring-gray-200'">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
            </div>
        </template>

        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold" :class="fileName ? 'text-cvsu-green-dark' : 'text-gray-700'" x-text="fileName || 'Tap to choose file'"></p>
            <p class="text-xs text-gray-500" x-text="fileName ? `Ready to upload · ${fileSize}` : '{{ $hint ?: 'Select a file from your device' }}'"></p>
        </div>

        <template x-if="fileName">
            <button
                type="button"
                @click.prevent="clear()"
                class="shrink-0 rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-100"
            >
                Remove
            </button>
        </template>
    </label>
</div>
