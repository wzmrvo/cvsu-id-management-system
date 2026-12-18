<x-errors.page
    :status="429"
    title="Too Many Requests"
    message="You're making requests too quickly. Please wait before trying again."
    detail="This limit helps keep the CvSU ID Portal responsive for all students."
    icon="clock"
    tone="amber"
    :exception="$exception ?? null"
    primary-action="retry"
    primary-label="Try Again"
    secondary-action="home"
    :show-retry-wait="true"
/>
