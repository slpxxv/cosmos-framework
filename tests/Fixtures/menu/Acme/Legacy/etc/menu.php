<?php

return [
    'Acme_Legacy::pages' => ['title' => 'Acme pages', 'parent' => 'Cosmos_Media::content', 'route' => 'admin.dashboard', 'sort' => 1],
    'Acme_Legacy::report' => ['title' => 'Acme report', 'parent' => 'Cosmos_Backend::system_tools', 'route' => 'admin.dashboard'],
    'Acme_Legacy::shipping' => ['title' => 'Acme shipping', 'parent' => 'Cosmos_Backend::system_configuration', 'route' => 'admin.dashboard', 'sort' => 90],
    'Acme_Legacy::invites' => ['title' => 'Acme invites', 'parent' => 'Cosmos_Backend::system_permissions', 'route' => 'admin.dashboard'],
    'Acme_Legacy::health' => ['title' => 'Acme health', 'parent' => 'Cosmos_Backend::system', 'route' => 'admin.dashboard', 'sort' => 30],
    'Acme_Legacy::shop' => ['title' => 'Acme shop', 'sort' => 50],
    'Acme_Legacy::orders' => ['title' => 'Acme orders', 'parent' => 'Acme_Legacy::shop', 'route' => 'admin.dashboard'],
];
