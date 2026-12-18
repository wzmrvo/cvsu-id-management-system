<x-errors.page
    :status="400"
    title="Bad Request"
    message="We couldn't process your request."
    detail="Please check the link or form inputs and try again."
    icon="alert"
    tone="amber"
    :exception="$exception ?? null"
    primary-action="back"
    secondary-action="home"
/>
