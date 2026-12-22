<?php

return [
    'tms_base_url' => rtrim((string) env('TMS_BASE_URL', 'http://tms.invalid'), '/'),
    'tms_timeout_seconds' => (int) env('TMS_TIMEOUT_SECONDS', 15),
    'login_max_attempts' => (int) env('DPR_LOGIN_MAX_ATTEMPTS', 5),
    'login_decay_seconds' => (int) env('DPR_LOGIN_DECAY_SECONDS', 300),
    'sync_drain_limit' => (int) env('DPR_SYNC_DRAIN_LIMIT', 50),
];
