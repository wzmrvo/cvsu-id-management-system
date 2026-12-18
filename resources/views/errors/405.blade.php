<x-errors.page
    :status="405"
    title="Method Not Allowed"
    message="This action is not available through this request."
    detail="You may have followed a link or refreshed a form action directly. Return to the previous page to try again safely."
    icon="ban"
    tone="amber"
    :exception="$exception ?? null"
    primary-action="back"
    primary-label="Return to Previous Page"
    secondary-action="home"
/>
