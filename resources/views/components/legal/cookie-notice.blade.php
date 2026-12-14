@php
    $bannerMode = (string) (\App\Models\Setting::getValue('legal.cookie_banner_mode', ['value' => 'notice'])['value'] ?? 'notice');
@endphp

<div
    x-data="{
        show: false,
        init() {
            try {
                if (!localStorage.getItem('cvsu_cookie_notice_dismissed')) {
                    this.show = true;
                }
            } catch (e) {
                this.show = true;
            }
        },
        dismiss() {
            this.show = false;
            try {
                localStorage.setItem('cvsu_cookie_notice_dismissed', '1');
            } catch (e) {}
        }
    }"
    x-show="show"
    x-cloak
    role="region"
    aria-label="Cookie notice"
    class="fixed bottom-4 right-4 z-40 max-w-sm rounded-xl border border-gray-200 bg-white p-4 shadow-lg"
>
    <p class="text-xs leading-relaxed text-gray-700">
        @if ($bannerMode === 'consent')
            We use essential cookies and optional cookies only with your consent.
        @else
            We use only the strictly necessary cookies needed to sign you in and keep your session secure. No analytics or ad cookies are used.
        @endif
        <a href="{{ route('legal.cookies') }}" class="font-semibold text-cvsu-green hover:underline">Cookie Policy</a>
    </p>
    <div class="mt-2.5 flex justify-end">
        <button type="button" x-on:click="dismiss()" class="rounded-lg bg-cvsu-green px-3 py-1.5 text-xs font-semibold text-white hover:bg-cvsu-green-dark">
            Got it
        </button>
    </div>
</div>
