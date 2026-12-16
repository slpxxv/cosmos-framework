<?php

return [
    'Cosmos_User::users_manage' => [
        'title' => 'All users',
        'parent' => 'Cosmos_Backend::system_permissions',
        'route' => 'admin.users.index',
        'sort' => 10,
    ],
    'Cosmos_User::roles_manage' => [
        'title' => 'Roles',
        'parent' => 'Cosmos_Backend::system_permissions',
        'route' => 'admin.roles.index',
        'sort' => 20,
    ],
];
