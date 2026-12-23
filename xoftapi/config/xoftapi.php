<?php

return [
    'engine_url' => env('WA_ENGINE_URL', 'http://127.0.0.1:3001'),
    'engine_secret' => env('WA_ENGINE_SECRET', 'xoftapi-local-secret'),
    'engine_timeout' => (int) env('WA_ENGINE_TIMEOUT', 30),
    'default_daily_limit' => (int) env('WA_DEFAULT_DAILY_LIMIT', 200),
    'min_delay_seconds' => (int) env('WA_MIN_DELAY_SECONDS', 5),
    'max_delay_seconds' => (int) env('WA_MAX_DELAY_SECONDS', 15),
];
