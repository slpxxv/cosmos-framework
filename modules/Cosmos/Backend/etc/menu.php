<?php

return [
    'Cosmos_Backend::dashboard' => [
        'title' => 'Dashboard',
        'icon' => 'dashboard',
        'route' => 'admin.dashboard',
        'sort' => 10,
    ],
    'Cosmos_Backend::system' => [
        'title' => 'System',
        'icon' => 'system',
        'sort' => 900,
    ],
    'Cosmos_Backend::system_configuration' => [
        'title' => 'Configuration',
        'parent' => 'Cosmos_Backend::system',
        'sort' => 10,
        'acl' => null,
    ],
    'Cosmos_Backend::system_tools' => [
        'title' => 'Tools',
        'parent' => 'Cosmos_Backend::system',
        'sort' => 20,
        'acl' => null,
    ],
    'Cosmos_Backend::system_permissions' => [
        'title' => 'Permissions',
        'parent' => 'Cosmos_Backend::system',
        'sort' => 30,
        'acl' => null,
    ],
    'Cosmos_Backend::cache' => [
        'title' => 'Cache management',
        'parent' => 'Cosmos_Backend::system_tools',
        'route' => 'admin.cache.index',
        'sort' => 10,
    ],
    'Cosmos_Backend::modules' => [
        'title' => 'Modules',
        'parent' => 'Cosmos_Backend::system_tools',
        'route' => 'admin.modules.index',
        'sort' => 20,
    ],
];
