<?php

return [
    'Cosmos_Backend::system' => [
        'children' => [
            'Cosmos_User::users' => [
                'label' => 'Users & roles',
                'sort' => 30,
                'children' => [
                    'Cosmos_User::users_manage' => ['label' => 'Manage users', 'sort' => 10],
                    'Cosmos_User::roles_manage' => ['label' => 'Manage roles', 'sort' => 20],
                ],
            ],
        ],
    ],
];
