<?php

return [
    'allow_hard_delete' => (bool) env('ALLOW_DATA_HARD_DELETE', false),
    'allow_floor_override' => (bool) env('ALLOW_DATA_FLOOR_OVERRIDE', false),
    'allow_log_clear_all' => (bool) env('ALLOW_LOG_CLEAR_ALL', false),
    'allow_data_reset' => (bool) env('ALLOW_DATA_RESET', false),
    'allow_destructive_in_production' => (bool) env('ALLOW_DESTRUCTIVE_IN_PRODUCTION', false),
];
