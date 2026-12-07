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
    ],

    'media' => [
        'disk' => env('COSMOS_MEDIA_DISK', 'public'),
        'max_bytes' => 10 * 1024 * 1024,
        'widths' => [320, 640, 1024, 1600],
    ],

    'schedule' => [],

    'settings' => [],

    'frame_options' => env('COSMOS_FRAME_OPTIONS', 'SAMEORIGIN'),
];
