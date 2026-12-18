<x-errors.page
    :status="422"
    title="Validation Error"
    message="Some information needs your attention."
    detail="Please return to the previous page and review the required fields before submitting again."
    icon="alert"
    tone="amber"
    :exception="$exception ?? null"
    primary-action="back"
    primary-label="Return to Previous Page"
    secondary-action="home"
/>
