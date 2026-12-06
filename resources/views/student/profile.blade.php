<x-layouts.portal role="student" active="profile" title="Profile">
    <x-ui.page-header title="Profile and account" subtitle="Your details come from your CvSU student record." :crumbs="[['Dashboard', '/student/dashboard'], ['Profile', null]]" />
    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card class="border-0 lg:col-span-3">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-semibold">Official student record</h2>
                <span class="rounded-full bg-cvsu-green-50 px-3 py-1 text-xs font-medium text-cvsu-green">Read-only</span>
            </div>
            <dl class="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                @foreach([['Full name','Juan Miguel Dela Cruz Santos'],['Student number','2024-10352'],['College','College of Engineering and Information Technology'],['Course · year','BS Information Technology · 3rd year'],['Verified CvSU email','juanmiguel.santos@cvsu.edu.ph']] as [$label, $value])
                    <div class="rounded-lg bg-cvsu-bg p-3">
                        <dt class="text-xs font-medium text-cvsu-muted">{{ $label }}</dt>
                        <dd class="mt-1 break-words font-medium text-cvsu-ink">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-4 text-xs text-cvsu-muted">These details come from your official CvSU record and cannot be edited here. Contact the Registrar's Office to request a correction.</p>
        </x-ui.card>

        <x-ui.card class="border-0 lg:col-span-2">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-semibold">Contact preferences</h2>
                <span class="rounded-full bg-cvsu-green-50 px-3 py-1 text-xs font-medium text-cvsu-green">Editable</span>
            </div>
            <form
                class="grid gap-4"
                x-on:submit.prevent="$dispatch('toast', { message: 'Preview only · contact and notification preferences were not saved.', type: 'info' })"
            >
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field
                        label="Contact number"
                        name="contact"
                        type="tel"
                        value="0917 000 0000"
                        autocomplete="tel"
                        required
                    />
                    <div class="rounded-lg bg-cvsu-bg p-4">
                        <label for="portal-notifications" class="flex items-center justify-between gap-3 text-sm font-medium">
                            <span>Portal notifications</span>
                            <input
                                id="portal-notifications"
                                name="portal_notifications"
                                type="checkbox"
                                checked
                                class="h-5 w-5 rounded border-gray-300 text-cvsu-green focus:ring-cvsu-green"
                            >
                        </label>
                        <p class="mt-2 text-xs text-cvsu-muted">Receive updates in your CvSU ID portal.</p>
                    </div>
                </div>
                <div class="rounded-lg bg-cvsu-green-50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-medium text-cvsu-ink">CvSU Gmail notifications</p>
                        <span class="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-cvsu-green">Coming soon</span>
                    </div>
                    <p class="mt-1 text-xs text-cvsu-muted">Planned for your verified @cvsu.edu.ph email.</p>
                </div>
                <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center">
                    <x-ui.button type="submit">Save contact &amp; preferences</x-ui.button>
                    <p class="text-xs text-cvsu-muted">Preview only. Changes are not saved to your CvSU account yet.</p>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card class="border-0 lg:col-span-1">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-semibold">Password</h2>
                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600">Prototype only</span>
            </div>
            <p class="mb-4 text-xs text-cvsu-muted">Password changes are not connected yet.</p>
            <form class="grid gap-4" onsubmit="return false">
                <x-ui.field label="Current password" name="current" type="password" />
                <x-ui.field label="New password" name="new" type="password" />
                <x-ui.field label="Confirm new password" name="confirm" type="password" />
                <div>
                    <x-ui.button x-data x-on:click="$dispatch('toast', { message: 'Prototype only · password not changed.', type: 'info' })">Update password</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.portal>
