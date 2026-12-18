<x-errors.page
    :status="503"
    title="System Temporarily Unavailable"
    message="We're currently unable to process your request. This may be due to temporary server unavailability or maintenance."
    detail="Please wait a moment and try again. If the problem continues, contact the system administrator."
    icon="server"
    tone="amber"
    :exception="$exception ?? null"
    primary-action="retry"
    primary-label="Try Again"
    secondary-action="home"
    :show-support="true"
>
    <p class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-medium text-gray-700">
        The system is temporarily unavailable.
    </p>
</x-errors.page>
