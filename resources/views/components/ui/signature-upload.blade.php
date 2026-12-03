{{-- Frontend-only upload and preview for a handwritten signature image. --}}
@props(['name' => 'signature'])
<div x-data="{
        fileName: null, previewSrc: null, error: '', isLoading: false,
        pick(event) {
            const file = event.target.files[0];
            if (!file) { return; }

            if (this.previewSrc) { URL.revokeObjectURL(this.previewSrc); }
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
        clear() {
            if (this.previewSrc) { URL.revokeObjectURL(this.previewSrc); }
            this.fileName = null;
            this.previewSrc = null;
            this.error = '';
            this.isLoading = false;
            this.$refs.signatureInput.value = '';
            this.$dispatch('signature-change', { name: null, src: null, ok: false });
        }
    }" class="space-y-5">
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

    <div>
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

    <figure x-show="previewSrc" x-cloak class="max-w-md">
        <figcaption class="mb-2 text-sm font-medium text-gray-700">Signature preview</figcaption>
        <div class="grid min-h-28 place-items-center overflow-hidden rounded-lg border border-gray-200 bg-white p-4">
            <img :src="previewSrc" alt="Preview of uploaded handwritten signature" class="max-h-40 max-w-full object-contain">
        </div>
        <button type="button" x-on:click="clear()" class="mt-2 text-sm font-medium text-red-700 hover:underline">Remove signature</button>
    </figure>

    <p class="text-xs text-gray-500">This frontend demo previews the image in your browser only; it does not upload or save signature files.</p>
</div>
