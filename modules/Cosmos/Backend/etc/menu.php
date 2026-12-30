<?php

/*
 * Two levels: the top items are the sections of the dark rail, their children the pages of the second
 * column. An item between the two, without a route, is a caption over its pages and shows only while
 * it has some.
 */
return [
    'Cosmos_Backend::dashboard' => [
        'title' => 'Dashboard',
        'icon' => 'dashboard',
        'route' => 'admin.dashboard',
        'sort' => 10,
    ],
    'Cosmos_Backend::access' => [
        'title' => 'Access',
        'icon' => 'users',
        'sort' => 700,
        'acl' => null,
    ],
    'Cosmos_Backend::settings' => [
        'title' => 'Settings',
        'icon' => 'settings',
        'sort' => 800,
        'acl' => null,
    ],
    'Cosmos_Backend::system' => [
        'title' => 'System',
        'icon' => 'system',
        'sort' => 900,
    ],
    'Cosmos_Backend::system_configuration' => [
        'title' => 'Configuration',
        'parent' => 'Cosmos_Backend::settings',
        'sort' => 10,
        'acl' => null,
    ],
    'Cosmos_Backend::settings_site' => [
        'title' => 'Site',
        'parent' => 'Cosmos_Backend::settings',
        'sort' => 20,
        'acl' => null,
    ],
    'Cosmos_Backend::settings_mail' => [
        'title' => 'Mail',
        'parent' => 'Cosmos_Backend::settings',
        'sort' => 30,
        'acl' => null,
    ],
    // The two groups of 0.1, kept for the items that modules still put in them
    'Cosmos_Backend::system_permissions' => [
        'title' => 'Permissions',
        'parent' => 'Cosmos_Backend::access',
        'sort' => 90,
        'acl' => null,
    ],
    'Cosmos_Backend::system_tools' => [
        'title' => 'Tools',
        'parent' => 'Cosmos_Backend::system',
        'sort' => 90,
        'acl' => null,
    ],
    'Cosmos_Backend::cache' => [
        'title' => 'Cache management',
        'parent' => 'Cosmos_Backend::system',
        'route' => 'admin.cache.index',
        'sort' => 10,
    ],
    'Cosmos_Backend::modules' => [
        'title' => 'Modules',
        'parent' => 'Cosmos_Backend::system',
        'route' => 'admin.modules.index',
        'sort' => 20,
    ],
];
