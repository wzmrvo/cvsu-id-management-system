<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Activity Log Event Taxonomy
    |--------------------------------------------------------------------------
    */
    'always_logged' => [
        'auth.login',
        'auth.login_failed',
        'auth.logout',
        'auth.password_reset_requested',
        'auth.password_reset_completed',
        'application.submitted',
        'application.status_changed',
        'application.correction_submitted',
        'claim.verified',
        'claim.marked_claimed',
        'print_job.created',
        'print_job.printed',
        'data_management.trash',
        'data_management.restore',
        'data_management.purge',
        'data_management.anonymize',
        'data_management.auto_purge',
    ],

    'never_logged' => [
        'healthcheck.ping',
        'assets.manifest',
        'notifications.poll',
    ],

    'summarized' => [
        'records.import_row_skipped',
        'messages.search_users',
    ],
];
