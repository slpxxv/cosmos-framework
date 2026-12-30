<?php

return [
    'Cosmos_User::users_manage' => [
        'title' => 'Users',
        'parent' => 'Cosmos_Backend::access',
        'route' => 'admin.users.index',
        'sort' => 10,
    ],
    'Cosmos_User::roles_manage' => [
        'title' => 'Roles',
        'parent' => 'Cosmos_Backend::access',
        'route' => 'admin.roles.index',
        'sort' => 20,
    ],
];
