<x-layouts.portal :role="$role" active="security" title="Account &amp; Password">
    <x-ui.page-header title="Account &amp; Password" subtitle="Update your password with 6-digit email verification." />

    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <x-account.change-password-card :user="$user" />
</x-layouts.portal>
