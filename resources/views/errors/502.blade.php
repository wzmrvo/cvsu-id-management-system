<x-errors.page
    :status="502"
    title="Bad Gateway"
    message="The server is temporarily having trouble responding."
    detail="Please wait a moment and retry your request."
    icon="server"
    tone="amber"
    :exception="$exception ?? null"
    primary-action="retry"
    primary-label="Retry"
    secondary-action="home"
    :show-support="true"
/>
