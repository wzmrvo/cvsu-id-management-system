<x-errors.page
    :status="504"
    title="Gateway Timeout"
    message="The server took too long to respond."
    detail="Please wait a moment and retry your request."
    icon="clock"
    tone="amber"
    :exception="$exception ?? null"
    primary-action="retry"
    primary-label="Retry"
    secondary-action="home"
    :show-support="true"
/>
