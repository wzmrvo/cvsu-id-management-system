{{-- Frontend-only photo preparation with technical checks and a fixed 1:1 preview. --}}
@props(['name' => 'photo'])
<div x-data="{
        src: null, croppedSrc: null, aiEnhancedSrc: null, aiLoading: false, aiNotice: '', aiLimitHit: false, checks: [], ok: false, fileName: null, error: '', prompt: 'Enhance this photo; lessen contrast; lessen saturation; retain facial structure; white background; color correction; lighting correction; change to white polo; 1x1 aspect ratio.', copyMessage: '',
        async autoEnhance(file) {
            this.aiLoading = true;
            this.aiNotice = '';
            this.aiLimitHit = false;
            this.aiEnhancedSrc = null;
            try {
                const form = new FormData();
                form.append('photo', file);
                const csrf = document.querySelector('meta[name=csrf-token]')?.content || '';
                const res = await fetch('{{ route('student.photo.enhance') }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: form
                });
                const data = await res.json();
                this.aiNotice = data.message || '';
                this.aiLimitHit = !!data.limit_hit || !data.ok;
                if (data.ok && data.data_url) {
                    this.aiEnhancedSrc = data.data_url;
                    this.croppedSrc = data.data_url;
                    this.$dispatch('photo-change', { name: file.name, ok: this.ok, src: this.src, croppedSrc: data.data_url });
                }
            } catch (e) {
                this.aiLimitHit = true;
                this.aiNotice = 'AI auto-enhancement is currently unavailable. Please use the prompt below in your own Gemini / AI tool.';
            }
            this.aiLoading = false;
        },
        async copyPrompt() {
            let copied = false;
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(this.prompt);
                    copied = true;
                }
            } catch (error) {
                copied = false;
            }

            if (!copied && document.execCommand) {
                const textArea = document.createElement('textarea');
                textArea.value = this.prompt;
                textArea.setAttribute('readonly', '');
                textArea.style.position = 'fixed';
                textArea.style.left = '-9999px';
                document.body.appendChild(textArea);
                textArea.select();
                try {
                    copied = document.execCommand('copy');
                } catch (error) {
                    copied = false;
                } finally {
                    textArea.remove();
                }
            }

            this.copyMessage = copied ? 'Prompt copied.' : 'Copy is unavailable. Select the prompt text to copy it.';
        },
        pick(e) {
            const f = e.target.files[0];
            if (!f) { return; }
            if (this.src && this.src.startsWith('blob:')) { URL.revokeObjectURL(this.src); }
            this.src = null; this.croppedSrc = null; this.error = ''; this.copyMessage = ''; this.checks = []; this.ok = false;
            this.fileName = f.name;
            const typeOk = ['image/jpeg', 'image/png'].includes(f.type);
            const sizeOk = f.size <= 2 * 1024 * 1024;
            this.checks = [
                { label: 'JPG or PNG file', ok: typeOk },
                { label: 'Under 2 MB', ok: sizeOk },
            ];
            if (!typeOk || !sizeOk) {
                this.error = !typeOk ? 'Choose a JPG or PNG image.' : 'Choose an image smaller than 2 MB.';
                this.$dispatch('photo-change', { name: f.name, ok: false, src: null, croppedSrc: null });
                return;
            }

            this.src = URL.createObjectURL(f);
            const img = new Image();
            img.onload = () => {
                const crop = window.photoPreparation.getSquareCrop(img.naturalWidth, img.naturalHeight);
                this.checks.push({ label: 'At least 300 x 300 px', ok: !!crop });
                if (!crop) {
                    this.error = 'This image is smaller than 300 x 300 pixels. Upload a higher-resolution photo.';
                    this.$dispatch('photo-change', { name: f.name, ok: false, src: this.src, croppedSrc: null });
                    return;
                }

                try {
                    this.croppedSrc = window.photoPreparation.createSquarePhotoPreview(img, crop);
                } catch (error) {
                    this.error = 'The square preview could not be prepared. Choose another photo.';
                    this.$dispatch('photo-change', { name: f.name, ok: false, src: this.src, croppedSrc: null });
                    return;
                }

                this.checks.push({ label: '1:1 preview ready (' + window.photoPreparation.outputSize + ' x ' + window.photoPreparation.outputSize + ' px)', ok: true });
                this.ok = this.checks.every(c => c.ok);
                this.$dispatch('photo-change', { name: f.name, ok: this.ok, src: this.src, croppedSrc: this.croppedSrc });
                if (this.ok) {
                    this.autoEnhance(f);
                }
            };
            img.onerror = () => {
                this.error = 'The image could not be opened. Choose a valid JPG or PNG photo.';
                this.checks.push({ label: 'Image can be opened', ok: false });
                this.$dispatch('photo-change', { name: f.name, ok: false, src: this.src, croppedSrc: null });
            };
            img.src = this.src;
        }
    }" class="space-y-5">
    <div class="rounded-xl border border-cvsu-green/20 bg-cvsu-green-50/70 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-sm font-semibold text-cvsu-green-dark">1×1 Photo Reminders</h3>
            <span class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold text-cvsu-green-dark ring-1 ring-cvsu-green/20">CvSU ID Standard</span>
        </div>
        <ul class="mt-2.5 grid gap-2 text-xs text-gray-700 sm:grid-cols-2">
            <li class="flex items-start gap-1.5"><span class="mt-0.5 text-cvsu-green">•</span><span>Recent, front-facing photo with one person and a centered face.</span></li>
            <li class="flex items-start gap-1.5"><span class="mt-0.5 text-cvsu-green">•</span><span>Even lighting, natural skin tone, and no heavy filters or shadows.</span></li>
            <li class="flex items-start gap-1.5"><span class="mt-0.5 text-cvsu-green">•</span><span>Plain white background and wearing a white polo / CvSU uniform.</span></li>
            <li class="flex items-start gap-1.5"><span class="mt-0.5 text-cvsu-green">•</span><span>Face and shoulders fit cleanly inside the 1:1 square preview.</span></li>
        </ul>
    </div>

    <input type="hidden" name="enhanced_photo_data" x-bind:value="aiEnhancedSrc || croppedSrc || ''">

    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs" :class="aiLimitHit ? 'ring-2 ring-amber-400/80 border-amber-300' : ''">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-md bg-cvsu-gold/20 px-2 py-0.5 text-[11px] font-semibold text-cvsu-green-dark">Free Studio Guide</span>
                    <p class="text-sm font-semibold text-cvsu-green-dark">Need a white polo &amp; white background?</p>
                </div>
                <p class="text-xs leading-relaxed text-gray-600">
                    Copy this prompt and open <span class="font-medium text-gray-800">Gemini (Free)</span> to convert any selfie into a 1×1 white-polo ID photo, then upload the result below.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <button type="button" x-on:click="copyPrompt()" class="inline-flex items-center gap-1.5 rounded-lg border border-cvsu-green bg-cvsu-green-50 px-3 py-2 text-xs font-semibold text-cvsu-green-dark transition hover:bg-cvsu-green hover:text-white">
                    <span x-text="copyMessage ? '✓ Copied' : 'Copy prompt'"></span>
                </button>
                <a href="https://gemini.google.com/app" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-lg bg-cvsu-green px-3 py-2 text-xs font-semibold text-white transition hover:bg-cvsu-green-dark">
                    <span>Open Gemini (Free)</span>
                    <span aria-hidden="true">↗</span>
                </a>
            </div>
        </div>
        <p class="mt-3 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 font-mono text-xs leading-relaxed text-gray-800 select-all" x-text="prompt"></p>
        <p x-show="copyMessage" x-cloak role="status" class="mt-2 text-xs font-medium text-cvsu-green" x-text="copyMessage"></p>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-gray-700">Upload your photo *</label>
            <label for="{{ $name }}" class="relative flex aspect-square w-full max-w-xs cursor-pointer flex-col items-center justify-center overflow-hidden rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 text-center text-sm text-gray-600 transition hover:border-cvsu-green hover:bg-cvsu-green-50/40 focus-within:ring-2 focus-within:ring-cvsu-green/30">
                <span class="flex flex-col items-center px-5">
                    <span class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-full bg-cvsu-green-50 text-cvsu-green ring-1 ring-cvsu-green/20">
                        <x-ui.icon name="camera" class="h-5 w-5" />
                    </span>
                    <span class="font-semibold text-cvsu-green-dark" x-text="fileName ? 'Replace photo' : 'Choose photo'"></span>
                    <span class="mt-1 text-xs text-gray-500">JPG or PNG · up to 2 MB</span>
                </span>
                <input id="{{ $name }}" name="{{ $name }}" type="file" accept="image/png,image/jpeg" class="sr-only" x-on:change="pick($event)">
            </label>
            <p x-show="fileName" x-cloak class="mt-2 text-xs text-gray-600">Selected: <span x-text="fileName" class="font-semibold text-gray-800"></span></p>
        </div>

        <div class="flex flex-col justify-between space-y-4">
            <div>
                <p class="text-sm font-medium text-gray-700">Photo checks</p>
                <ul class="mt-2 space-y-1.5 text-sm">
                    <template x-if="checks.length === 0"><li class="text-xs text-gray-500">Upload a photo to verify file type, size, and 1×1 readiness.</li></template>
                    <template x-for="check in checks" :key="check.label">
                        <li class="flex items-start gap-2" :class="check.ok ? 'text-cvsu-green-dark' : 'text-red-700'">
                            <span x-text="check.ok ? '✓' : '✗'" class="font-bold"></span><span x-text="check.label"></span>
                        </li>
                    </template>
                </ul>
                <p x-show="error" x-cloak role="alert" class="mt-3 text-sm text-red-700" x-text="error"></p>
            </div>

            <div x-show="aiLoading" x-cloak class="rounded-xl border border-cvsu-green/25 bg-cvsu-green-50 p-3.5 text-xs font-medium text-cvsu-green-dark">
                Applying automatic 1×1 studio polish (crop, lighting, contrast &amp; saturation)...
            </div>

            <div x-show="!aiLoading && aiNotice" x-cloak
                 :class="aiLimitHit ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-cvsu-green/25 bg-cvsu-green-50 text-cvsu-green-dark'"
                 class="rounded-xl border p-3.5 text-xs leading-relaxed" role="status">
                <p class="font-semibold" x-text="aiLimitHit ? 'Local 1×1 studio polish applied' : 'AI studio polish applied'"></p>
                <p class="mt-1" x-text="aiNotice"></p>
            </div>
        </div>
    </div>

    <div x-show="src" x-cloak class="grid gap-4 sm:grid-cols-2">
        <figure>
            <figcaption class="mb-2 flex items-center justify-between text-sm font-medium text-gray-700">
                <span>Original upload</span>
            </figcaption>
            <div class="grid aspect-square place-items-center overflow-hidden rounded-xl border border-gray-200 bg-gray-50">
                <img :src="src" alt="Original uploaded photo" class="h-full w-full object-contain">
            </div>
        </figure>
        <figure x-show="croppedSrc">
            <figcaption class="mb-2 flex flex-wrap items-center justify-between gap-2 text-sm font-medium text-gray-700">
                <span>1:1 ID preview</span>
                <span x-show="!aiLoading && aiEnhancedSrc" x-cloak
                      :class="aiLimitHit ? 'bg-amber-100 text-amber-900' : 'bg-cvsu-green-50 text-cvsu-green-dark'"
                      class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                      x-text="aiLimitHit ? 'Local 1×1 polish' : 'AI Studio Ready'"></span>
            </figcaption>
            <div class="grid aspect-square place-items-center overflow-hidden rounded-xl border border-gray-200 bg-white">
                <img :src="croppedSrc" alt="Square-cropped photo preview" class="h-full w-full object-contain">
            </div>
        </figure>
    </div>

</div>
