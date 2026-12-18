@props([
    'status' => 500,
    'title' => 'Internal Server Error',
    'message' => 'Something went wrong while processing your request.',
    'detail' => null,
    'icon' => 'alert',
    'tone' => 'green',
    'exception' => null,
    'primaryAction' => 'home',
    'primaryLabel' => null,
    'secondaryAction' => null,
    'secondaryLabel' => null,
    'showSupport' => false,
    'showRetryWait' => false,
])
@php
    $statusCode = (int) $status;
    $ctx = app(\App\Services\Errors\ErrorHandlerService::class)->viewContext(request(), $exception, $statusCode);

    $tones = [
        'green' => [
            'stripe' => 'bg-cvsu-green',
            'iconBg' => 'bg-cvsu-green-50 text-cvsu-green ring-cvsu-green/20',
            'badge' => 'bg-cvsu-green-50 text-cvsu-green-dark ring-cvsu-green/25',
        ],
        'amber' => [
            'stripe' => 'bg-cvsu-gold',
            'iconBg' => 'bg-cvsu-gold-50 text-amber-800 ring-cvsu-gold/35',
            'badge' => 'bg-cvsu-gold-50 text-amber-900 ring-cvsu-gold/40',
        ],
        'red' => [
            'stripe' => 'bg-red-700/85',
            'iconBg' => 'bg-red-50 text-red-700 ring-red-200',
            'badge' => 'bg-red-50 text-red-700 ring-red-200',
        ],
        'slate' => [
            'stripe' => 'bg-gray-500',
            'iconBg' => 'bg-gray-100 text-gray-700 ring-gray-200',
            'badge' => 'bg-gray-100 text-gray-700 ring-gray-200',
        ],
    ];
    $palette = $tones[$tone] ?? $tones['green'];

    $waitControlled = $showRetryWait && $ctx['retryAfter'] !== null;

    $renderAction = function (?string $action, ?string $customLabel, string $variant) use ($ctx, $waitControlled): ?array {
        if ($action === null || $action === '') {
            return null;
        }

        return match ($action) {
            'retry' => [
                'kind' => 'link',
                'href' => $ctx['safeRetryUrl'],
                'label' => $ctx['isUnsafeMethod'] ? 'Return to Previous Page' : ($customLabel ?? 'Try Again'),
                'icon' => $ctx['isUnsafeMethod'] ? 'chevron-left' : 'rotate',
                'variant' => $variant,
                'waitGated' => $waitControlled,
            ],
            'refresh' => [
                'kind' => 'link',
                'href' => $ctx['safeRetryUrl'],
                'label' => $customLabel ?? 'Refresh Page',
                'icon' => $ctx['isUnsafeMethod'] ? 'chevron-left' : 'rotate',
                'variant' => $variant,
                'waitGated' => $waitControlled,
            ],
            'back' => $ctx['previousUrl'] !== null
                ? [
                    'kind' => 'link',
                    'href' => $ctx['previousUrl'],
                    'label' => $customLabel ?? 'Go Back',
                    'icon' => 'chevron-left',
                    'variant' => $variant,
                    'waitGated' => false,
                ]
                : [
                    'kind' => 'history-back',
                    'href' => $ctx['homeUrl'],
                    'label' => $customLabel ?? 'Go Back',
                    'icon' => 'chevron-left',
                    'variant' => $variant,
                    'waitGated' => false,
                ],
            'login' => [
                'kind' => 'link',
                'href' => $ctx['loginUrl'],
                'label' => $customLabel ?? 'Sign In',
                'icon' => 'lock',
                'variant' => $variant,
                'waitGated' => false,
            ],
            default => [
                'kind' => 'link',
                'href' => $ctx['homeUrl'],
                'label' => $customLabel ?? ($ctx['isAuthenticated'] ? 'Return to Portal' : 'Return Home'),
                'icon' => 'home',
                'variant' => $variant,
                'waitGated' => false,
            ],
        };
    };

    $actions = array_values(array_filter([
        $renderAction($primaryAction, $primaryLabel, 'primary'),
        $renderAction($secondaryAction, $secondaryLabel, 'outline'),
    ]));
@endphp

<x-layouts.public :title="$statusCode . ' · ' . $title" :error-mode="true">
    <section
        aria-labelledby="error-page-title"
        class="cvsu-page-enter w-full max-w-xl overflow-hidden rounded-2xl border border-gray-200/90 bg-white shadow-sm"
    >
        <div class="h-1 w-full {{ $palette['stripe'] }}" aria-hidden="true"></div>

        <div
            class="p-6 sm:p-8"
            @if($waitControlled)
                x-data="{
                    remaining: {{ $ctx['retryAfter'] }},
                    timer: null,
                    init() {
                        this.timer = setInterval(() => {
                            if (this.remaining > 0) {
                                this.remaining--;
                            } else {
                                clearInterval(this.timer);
                            }
                        }, 1000);
                    }
                }"
            @endif
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset {{ $palette['iconBg'] }}">
                    <x-ui.icon :name="$icon" class="h-5 w-5" />
                </div>
                <span class="inline-flex items-center rounded-full px-2.5 py-1 font-mono text-xs font-semibold ring-1 ring-inset {{ $palette['badge'] }}">
                    HTTP {{ $statusCode }}
                </span>
            </div>

            <h1 id="error-page-title" class="mt-5 break-words text-xl font-bold tracking-tight text-cvsu-ink sm:text-2xl">
                {{ $title }}
            </h1>

            <p class="mt-2 break-words text-sm leading-relaxed text-cvsu-ink/90 sm:text-base">
                {{ $message }}
            </p>

            @if(filled($detail))
                <p class="mt-2 break-words text-sm leading-relaxed text-cvsu-muted">
                    {{ $detail }}
                </p>
            @endif

            @if(trim((string) $slot) !== '')
                <div class="mt-4">
                    {{ $slot }}
                </div>
            @endif

            @if($showRetryWait)
                <div class="mt-4 rounded-xl border border-cvsu-gold/40 bg-cvsu-gold-50/70 px-4 py-3 text-xs leading-relaxed text-cvsu-ink sm:text-sm" role="status" aria-live="polite">
                    @if($waitControlled)
                        <p x-show="remaining > 0">
                            Please wait <span class="font-semibold tabular-nums" x-text="remaining">{{ $ctx['retryAfter'] }}</span> seconds before trying again.
                        </p>
                        <p x-show="remaining <= 0" x-cloak class="font-medium text-cvsu-green-dark">
                            You may try your request again now.
                        </p>
                    @else
                        <p>Please wait a short moment before making another request.</p>
                    @endif
                </div>
            @endif

            <div class="mt-6 flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
                @foreach($actions as $act)
                    @if($act['kind'] === 'history-back')
                        <x-ui.button
                            type="button"
                            :variant="$act['variant']"
                            class="w-full sm:w-auto"
                            x-data
                            x-on:click="if (window.history.length > 1) { window.history.back(); } else { window.location.assign('{{ $act['href'] }}'); }"
                        >
                            <x-ui.icon :name="$act['icon']" class="h-4 w-4" />
                            <span>{{ $act['label'] }}</span>
                        </x-ui.button>
                    @elseif($act['waitGated'])
                        <x-ui.button
                            :href="$act['href']"
                            :variant="$act['variant']"
                            class="w-full sm:w-auto"
                            x-bind:aria-disabled="remaining > 0 ? 'true' : null"
                            x-bind:class="remaining > 0 ? 'pointer-events-none opacity-50' : ''"
                            x-on:click="if (remaining > 0) { $event.preventDefault(); }"
                        >
                            <x-ui.icon :name="$act['icon']" class="h-4 w-4" />
                            <span>{{ $act['label'] }}</span>
                        </x-ui.button>
                    @else
                        <x-ui.button :href="$act['href']" :variant="$act['variant']" class="w-full sm:w-auto">
                            <x-ui.icon :name="$act['icon']" class="h-4 w-4" />
                            <span>{{ $act['label'] }}</span>
                        </x-ui.button>
                    @endif
                @endforeach

                @if($showSupport && $ctx['supportMailto'] !== null)
                    <x-ui.button :href="$ctx['supportMailto']" variant="ghost" class="w-full sm:w-auto">
                        <x-ui.icon name="mail" class="h-4 w-4" />
                        <span>Contact Support</span>
                    </x-ui.button>
                @endif
            </div>
        </div>

        <div class="space-y-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 sm:px-8">
            @if($ctx['testingPhase'])
                <x-errors.testing-banner :label="$ctx['testingLabel']" :message="$ctx['testingMessage']" />
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-500">
                <span>Reference: <span class="font-mono font-medium text-cvsu-ink">{{ $ctx['requestId'] }}</span></span>
                <span>{{ $ctx['timestamp'] }}</span>
            </div>
        </div>
    </section>
</x-layouts.public>
