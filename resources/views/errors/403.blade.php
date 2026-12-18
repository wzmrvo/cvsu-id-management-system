<x-errors.page
    :status="403"
    title="Forbidden"
    message="You don't have permission to access this resource."
    detail="If you believe you should have access, check that you are signed in with the correct CvSU account or contact the Registrar."
    icon="shield"
    tone="red"
    :exception="$exception ?? null"
    primary-action="home"
    secondary-action="back"
/>
