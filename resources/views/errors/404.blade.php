<x-errors.page
    :status="404"
    title="Not Found"
    message="The page you're looking for could not be found."
    detail="The link may be outdated or the page may have moved."
    icon="search"
    tone="green"
    :exception="$exception ?? null"
    primary-action="home"
    secondary-action="back"
/>
