<x-errors.page
    :status="419"
    title="Page Expired"
    message="Your session expired. Please refresh and try again."
    detail="For your security, forms expire after a period of inactivity. Refreshing will load a fresh page without resubmitting old data."
    icon="rotate"
    tone="amber"
    :exception="$exception ?? null"
    primary-action="refresh"
    primary-label="Refresh Page"
    secondary-action="login"
    secondary-label="Sign In Again"
/>
