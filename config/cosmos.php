<?php

return [
    'modules_path' => base_path('modules'),

    'modules_state' => base_path('config/modules.php'),

    'themes_path' => base_path('themes'),

    'admin_path' => env('COSMOS_ADMIN_PATH', 'admin'),

    'static_path' => public_path('static'),
    'static_url' => env('COSMOS_STATIC_URL', '/static'),

    'root_template' => 'Cosmos_Theme::root',

    'frontend' => [
        'renderer' => env('COSMOS_FRONTEND', 'blade'),
        'entry' => 'resources/js/app.tsx',
        'root_view' => 'cosmos::app',
        'inline_css' => 16384,
    ],

    'page_cache' => [
        'enabled' => env('COSMOS_PAGE_CACHE', true),
        'ttl' => (int) env('COSMOS_PAGE_CACHE_TTL', 3600),
        'skip_guards' => ['admin', 'web'],
        // Query parameters that do not make a separate copy of a page (Blade renderer only).
        'ignored_parameters' => [
            'utm_*', 'gclid', 'gclsrc', 'gbraid', 'wbraid', 'dclid', 'fbclid', 'msclkid', 'ttclid', 'twclid',
            'yclid', 'li_fat_id', 'igshid', 'mc_cid', 'mc_eid', '_gl',
        ],
    ],

    'media' => [
        'disk' => env('COSMOS_MEDIA_DISK', 'public'),
        'max_bytes' => 10 * 1024 * 1024,
        'widths' => [320, 640, 1024, 1600],
    ],

    // Cron of a task by its ID, false to turn it off; "cosmos_cache_prune" is the daily cache cleanup.
    'schedule' => [],

    'settings' => [],

    'frame_options' => env('COSMOS_FRAME_OPTIONS', 'SAMEORIGIN'),
];
