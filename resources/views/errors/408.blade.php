<x-errors.page
    :status="408"
    title="Request Timeout"
    message="The request took too long to complete."
    detail="Please check your connection and try again in a moment."
    icon="clock"
    tone="amber"
    :exception="$exception ?? null"
    primary-action="retry"
    primary-label="Try Again"
    secondary-action="home"
    :show-support="true"
/>
