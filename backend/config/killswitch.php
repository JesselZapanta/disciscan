<?php

return [
    'enabled' => env('KILL_SWITCH_ENABLED', true),

    'url' => env('KILL_SWITCH_URL', 'https://jesselzapanta.github.io/status-api/status.json'),

    'cache_seconds' => env('KILL_SWITCH_CACHE_SECONDS', 0),

    'timeout' => env('KILL_SWITCH_TIMEOUT', 3),
];
