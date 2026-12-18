<x-errors.page
    :status="500"
    title="Internal Server Error"
    message="Something went wrong while processing your request."
    detail="The issue has been recorded with the reference code below. Please try again shortly."
    icon="alert"
    tone="red"
    :exception="$exception ?? null"
    primary-action="retry"
    primary-label="Try Again"
    secondary-action="home"
    :show-support="true"
/>
