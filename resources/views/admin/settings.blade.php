<x-layouts.portal role="admin" active="settings" title="Settings">
    <x-ui.page-header title="System settings" subtitle="Configure claiming limits, COR requirement, and the Registrar signatory printed on the ID." :crumbs="[['System administration', route('admin.dashboard')], ['Settings', null]]" />

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="grid max-w-4xl gap-6">
        @csrf
        <x-ui.card title="Claiming slot capacity and rules">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.field label="AM slot capacity (per day)" name="am_limit" type="number" :value="$slotCapacity['am_limit'] ?? 60" required />
                <x-ui.field label="PM slot capacity (per day)" name="pm_limit" type="number" :value="$slotCapacity['pm_limit'] ?? 60" required />
                <x-ui.field label="Reschedule limit" name="reschedule_limit" type="number" :value="\App\Models\Setting::getValue('reschedule_limit', ['value' => 1])['value'] ?? 1" required />
            </div>
            <label class="mt-4 flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="cor_required" value="1" @checked($corRequired['enabled'] ?? false) class="h-4 w-4 rounded border-gray-300 text-cvsu-green">
                Require Certificate of Registration (COR) upload for New ID applications
            </label>
        </x-ui.card>

        <x-ui.card title="University Registrar signatory (ID Back Layout)">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field label="Signatory full name *" name="signatory_name" :value="$signatory['name'] ?? 'EDWINA O. RODEROS, RPm'" required />
                <x-ui.field label="Official title *" name="signatory_title" :value="$signatory['title'] ?? 'University Registrar'" required />
            </div>
            @if ($activeTemplate)
                <p class="mt-3 text-xs text-gray-500">Active card template: <strong>{{ $activeTemplate->name }}</strong> (v{{ $activeTemplate->version }} · {{ $activeTemplate->official_confirmed ? 'Official Confirmed' : 'Unconfirmed Baseline' }})</p>
            @endif

            <div class="mt-5 border-t border-gray-100 pt-5" x-data="{ sigData: '', confirmSigOpen: false }" x-on:signature-change="sigData = ($event.detail && $event.detail.ok && $event.detail.src && $event.detail.src.startsWith('data:image/')) ? $event.detail.src : ''">
                <p class="mb-2 text-sm font-semibold text-cvsu-ink">Registrar E-Signature (Live Draw or Photo Import)</p>
                <p class="mb-3 text-xs text-gray-500">Used when the finalized official ID back template is activated.</p>
                @if (! empty($signatory['signature_path']) || ! empty($signatory['signature_data_uri']))
                    <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-3">
                        <p class="mb-1.5 text-xs font-medium text-gray-600">Current saved signatory e-signature:</p>
                        <img src="{{ route('admin.settings.signatory-signature') }}" alt="Current registrar signature" class="max-h-20 object-contain">
                    </div>
                @endif
                <input type="hidden" name="signatory_signature_data" x-bind:value="sigData">
                <x-ui.signature-upload name="signatory_signature_file" :compact="true" />

                <div class="mt-4 flex items-center justify-end gap-3 border-t border-gray-100 pt-4">
                    <x-ui.button type="button" size="sm" x-on:click="confirmSigOpen = true">Save signatory &amp; e-signature</x-ui.button>
                </div>

                <div x-show="confirmSigOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
                    <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
                        <h3 class="text-base font-bold text-cvsu-ink">Confirm Signatory &amp; E-Signature Update</h3>
                        <p class="mt-2 text-xs leading-relaxed text-gray-600">
                            Save the University Registrar signatory name, title, and e-signature? This will replace any previously saved signatory e-signature.
                        </p>
                        <div class="mt-5 flex justify-end gap-2">
                            <x-ui.button type="button" variant="outline" size="sm" x-on:click="confirmSigOpen = false">Cancel</x-ui.button>
                            <x-ui.button type="submit" size="sm" busy>Confirm &amp; Save</x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Email and notification settings">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field label="Sender display name" name="mail_sender_name" :value="($mailSettings['sender_name'] ?? '') === 'Laravel' || empty($mailSettings['sender_name']) ? 'CvSU ID Portal' : $mailSettings['sender_name']" />
                <x-ui.field label="Reply-to address (optional)" name="mail_reply_to" type="email" :value="$mailSettings['reply_to'] ?? ''" />
                <x-ui.field label="Max emails per minute" name="mail_max_per_minute" type="number" :value="$mailSettings['max_per_minute'] ?? 20" />
                <x-ui.field label="Max emails per day" name="mail_max_per_day" type="number" :value="$mailSettings['max_per_day'] ?? 1500" />
                <x-ui.field label="Reminder lead time (days before claiming)" name="mail_reminder_lead_days" type="number" :value="$mailSettings['reminder_lead_days'] ?? 1" />
                <x-ui.field label="Test-mode redirect email (non-production)" name="mail_dev_redirect" type="email" :value="$mailDevRedirect['email'] ?? ''" />
            </div>
            <div class="mt-4 space-y-2 border-t border-gray-100 pt-4 text-sm text-gray-700">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Optional notifications (essential status emails cannot be disabled)</p>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="toggle_claiming_reminder" value="1" @checked($mailOptionalToggles['claiming_reminder'] ?? true) class="h-4 w-4 rounded border-gray-300 text-cvsu-green">
                    Send claiming reminder emails ahead of appointment date
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="toggle_id_ready" value="1" @checked($mailOptionalToggles['id_ready'] ?? true) class="h-4 w-4 rounded border-gray-300 text-cvsu-green">
                    Send email when ID card is marked printed / ready
                </label>
            </div>
        </x-ui.card>

        <div><x-ui.button type="submit" busy>Save settings</x-ui.button></div>
    </form>

    <div class="mt-6 max-w-4xl">
        <x-ui.card title="Test email delivery">
            <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                <p class="text-gray-600">Send a test email to your administrator inbox ({{ auth()->user()->email }}) to verify mail delivery.</p>
                <form method="POST" action="{{ route('admin.settings.test-email') }}">
                    @csrf
                    <x-ui.button type="submit" variant="outline" size="sm">Send test email</x-ui.button>
                </form>
            </div>
        </x-ui.card>
    </div>

    <div class="mt-6 max-w-5xl space-y-6">
        <x-ui.card title="Monthly Claiming Calendar and Date Availability Editor">
            <x-ui.calendar-editor :slots="$slots" :action="route('admin.claiming-calendar.date')" />
        </x-ui.card>
    </div>
</x-layouts.portal>
