<?php

return [
    'Cosmos_Backend::dashboard' => ['label' => 'Dashboard', 'sort' => 10],
    'Cosmos_Backend::system' => [
        'label' => 'System',
        'sort' => 900,
        'children' => [
            'Cosmos_Backend::cache' => ['label' => 'Cache management', 'sort' => 50],
            'Cosmos_Backend::modules' => ['label' => 'Modules', 'sort' => 60],
        ],
    ],
];
