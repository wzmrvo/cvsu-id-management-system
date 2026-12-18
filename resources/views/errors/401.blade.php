<x-errors.page
    :status="401"
    title="Unauthorized"
    message="Please sign in to continue."
    detail="Your account session is required to view this resource."
    icon="lock"
    tone="green"
    :exception="$exception ?? null"
    primary-action="login"
    secondary-action="home"
/>
