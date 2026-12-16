@props(['action'])

<x-ui.button
    type="button"
    variant="danger-outline"
    size="sm"
    @click="$dispatch('open-confirm-delete', {
        title: 'Delete conversation',
        message: 'Remove this conversation from your inbox? Once all participants delete it (or when deleted by Admin), it moves to Admin Trash.',
        actionUrl: '{{ $action }}',
        method: 'DELETE',
        permanent: false
    })"
>
    <x-ui.icon name="trash" class="h-4 w-4" />
    Delete conversation
</x-ui.button>
