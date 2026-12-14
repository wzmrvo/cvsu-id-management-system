{{-- Frontend-only upload, signature pad, and preview for a handwritten signature. --}}
@props(['name' => 'signature', 'compact' => false])
<div x-data="{
        mode: 'upload',
        fileName: null,
        previewSrc: null,
        error: '',
        isLoading: false,
        drawing: false,
        hasStroke: false,
        lastX: 0,
        lastY: 0,
        pick(event) {
            const file = event.target.files[0];
            if (!file) { return; }

            if (this.previewSrc && this.previewSrc.startsWith('blob:')) { URL.revokeObjectURL(this.previewSrc); }
            this.fileName = file.name;
            this.previewSrc = null;
            this.error = '';
            this.isLoading = false;
            this.$dispatch('signature-change', { name: file.name, src: null, ok: false });

            const validationError = window.signaturePreparation.getSignatureFileError(file);
            if (validationError) {
                this.error = validationError;
                return;
            }

            const source = URL.createObjectURL(file);
            const image = new Image();
            this.isLoading = true;
            image.onload = () => {
                this.previewSrc = source;
                this.isLoading = false;
                this.$dispatch('signature-change', { name: file.name, src: source, ok: true });
            };
            image.onerror = () => {
                URL.revokeObjectURL(source);
                this.fileName = null;
                this.isLoading = false;
                this.error = 'This image could not be opened. Choose a valid JPG or PNG image.';
                this.$dispatch('signature-change', { name: null, src: null, ok: false });
            };
            image.src = source;
        },
        getPoint(event) {
            const canvas = this.$refs.pad;
            const rect = canvas.getBoundingClientRect();
            const touch = event.touches ? event.touches[0] : event;
            return {
                x: (touch.clientX - rect.left) * (canvas.width / rect.width),
                y: (touch.clientY - rect.top) * (canvas.height / rect.height),
            };
        },
        startDraw(event) {
            event.preventDefault();
            this.drawing = true;
            const pt = this.getPoint(event);
            this.lastX = pt.x;
            this.lastY = pt.y;
        },
        moveDraw(event) {
            if (!this.drawing) return;
            event.preventDefault();
            const canvas = this.$refs.pad;
            const ctx = canvas.getContext('2d');
            const pt = this.getPoint(event);
            ctx.strokeStyle = '#000000';
            ctx.lineWidth = 3;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.beginPath();
            ctx.moveTo(this.lastX, this.lastY);
            ctx.lineTo(pt.x, pt.y);
            ctx.stroke();
            this.lastX = pt.x;
            this.lastY = pt.y;
            this.hasStroke = true;
        },
        endDraw() {
            if (!this.drawing) return;
            this.drawing = false;
            if (this.hasStroke) {
                const dataUrl = this.$refs.pad.toDataURL('image/png');
                this.fileName = 'drawn-signature.png';
                this.previewSrc = dataUrl;
                this.error = '';
                this.$dispatch('signature-change', { name: 'drawn-signature.png', src: dataUrl, ok: true });
            }
        },
        clearPad() {
            const canvas = this.$refs.pad;
            if (canvas) {
                canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
            }
            this.hasStroke = false;
            this.fileName = null;
            this.previewSrc = null;
            this.$dispatch('signature-change', { name: null, src: null, ok: false });
        },
        clear() {
            if (this.previewSrc && this.previewSrc.startsWith('blob:')) { URL.revokeObjectURL(this.previewSrc); }
            this.fileName = null;
            this.previewSrc = null;
            this.error = '';
            this.isLoading = false;
            this.hasStroke = false;
            if (this.$refs.signatureInput) { this.$refs.signatureInput.value = ''; }
            if (this.$refs.pad) { this.$refs.pad.getContext('2d').clearRect(0, 0, this.$refs.pad.width, this.$refs.pad.height); }
            this.$dispatch('signature-change', { name: null, src: null, ok: false });
        }
    }" class="space-y-5">
    @if (! $compact)
    <div class="rounded-lg bg-cvsu-green-50 p-4">
        <h3 class="text-sm font-semibold text-cvsu-green-dark">Signature Instructions</h3>

        <div class="mt-3 space-y-4 text-sm text-gray-700">
            <div>
                <p class="font-semibold text-gray-800">Option 1: Handwritten Signature</p>
                <ul class="mt-2 grid gap-2 list-disc pl-5">
                    <li>Write your usual signature using a plain black ballpoint pen on clean, white bond paper.</li>
                    <li>Keep the entire signature within the frame and make sure it is clear, dark, and readable.</li>
                    <li>Scan or take a well-lit photo of the paper. Keep it flat and avoid shadows, blur, filters, or extra marks.</li>
                </ul>
            </div>

            <div>
                <p class="font-semibold text-gray-800">Option 2: Digital Signature</p>
                <ul class="mt-2 grid gap-2 list-disc pl-5">
                    <li>Create a digital copy of your usual handwritten signature using a digital device or application.</li>
                    <li>Make sure the signature is plain black, clear, and easy to read.</li>
                    <li>Use a clean, white or transparent background. Avoid decorative effects, colored ink, or unnecessary elements.</li>
                </ul>
            </div>

            <div>
                <p class="font-semibold text-gray-800">Upload Requirements</p>
                <ul class="mt-2 grid gap-2 list-disc pl-5">
                    <li>Accepted formats: JPG or PNG.</li>
                    <li>Maximum file size: 2 MB.</li>
                    <li>Ensure that your complete signature is visible and readable.</li>
                </ul>
            </div>

            <p class="border-t border-cvsu-green-200 pt-3">
                <span class="font-semibold text-cvsu-green-dark">Reminder:</span>
                Whether handwritten and scanned or digitally prepared, your submitted signature must clearly represent your usual signature as used on official documents.
            </p>
        </div>
    </div>
    @endif

    {{-- Mode Switcher: Upload Image OR Draw Signature Pad --}}
    <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-1">
        <button type="button" x-on:click="mode = 'upload'"
            :class="mode === 'upload' ? 'bg-white text-cvsu-green shadow-xs' : 'text-gray-600 hover:text-cvsu-ink'"
            class="rounded-md px-3.5 py-1.5 text-xs font-semibold transition">
            Upload Signature Image
        </button>
        <button type="button" x-on:click="mode = 'draw'"
            :class="mode === 'draw' ? 'bg-white text-cvsu-green shadow-xs' : 'text-gray-600 hover:text-cvsu-ink'"
            class="rounded-md px-3.5 py-1.5 text-xs font-semibold transition">
            Draw Signature Pad
        </button>
    </div>

    {{-- Mode 1: Upload --}}
    <div x-show="mode === 'upload'">
        <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-gray-700">Handwritten signature image *</label>
        <label for="{{ $name }}" class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 bg-gray-50 px-4 py-6 text-center text-sm text-gray-600 transition hover:border-cvsu-green hover:bg-cvsu-green-50/50 focus-within:ring-2 focus-within:ring-cvsu-green/30">
            <x-ui.icon name="upload" class="mb-2 h-5 w-5 text-cvsu-green" />
            <span class="font-medium text-cvsu-green" x-text="fileName ? 'Choose a different image' : 'Choose signature image'"></span>
            <span class="mt-1 text-xs text-gray-500">JPG or PNG · up to 2 MB</span>
            <input id="{{ $name }}" name="{{ $name }}" type="file" accept="image/png,image/jpeg" class="sr-only" x-ref="signatureInput" x-on:change="pick($event)">
        </label>
        <p x-show="fileName" x-cloak class="mt-2 text-xs text-gray-500">Selected: <span x-text="fileName" class="font-medium"></span></p>
        <p x-show="isLoading" x-cloak role="status" class="mt-2 text-sm text-gray-600">Preparing signature preview…</p>
        <p x-show="error" x-cloak role="alert" class="mt-2 text-sm text-red-700" x-text="error"></p>
    </div>

    {{-- Mode 2: Draw on Signature Pad --}}
    <div x-show="mode === 'draw'" x-cloak class="space-y-2">
        <div class="flex items-center justify-between">
            <label class="text-sm font-medium text-gray-700">Draw your signature below *</label>
            <button type="button" x-on:click="clearPad()" class="text-xs font-semibold text-red-700 hover:underline">Clear pad</button>
        </div>
        <div class="overflow-hidden rounded-xl border-2 border-dashed border-gray-300 bg-white">
            <canvas x-ref="pad" width="560" height="180"
                class="h-44 w-full touch-none bg-white"
                style="cursor: url(&quot;data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24'><path d='M3 2l7 19 3-7 7-3z' fill='%23000000' stroke='%23ffffff' stroke-width='1.5'/></svg>&quot;) 3 2, default;"
                x-on:mousedown="startDraw($event)"
                x-on:mousemove="moveDraw($event)"
                x-on:mouseup="endDraw()"
                x-on:mouseleave="endDraw()"
                x-on:touchstart="startDraw($event)"
                x-on:touchmove="moveDraw($event)"
                x-on:touchend="endDraw()"></canvas>
        </div>
        <p class="text-xs text-gray-500">Sign using your mouse, trackpad, or touchscreen. Your drawn signature updates automatically when you lift your pen.</p>
    </div>

    <figure x-show="previewSrc" x-cloak class="max-w-md">
        <figcaption class="mb-2 text-sm font-medium text-gray-700">Signature preview</figcaption>
        <div class="grid min-h-28 place-items-center overflow-hidden rounded-lg border border-gray-200 bg-white p-4">
            <img :src="previewSrc" alt="Preview of signature" class="max-h-40 max-w-full object-contain">
        </div>
        <button type="button" x-on:click="clear()" class="mt-2 text-sm font-medium text-red-700 hover:underline">Remove signature</button>
    </figure>
</div>
