<?php

return [
    'Cosmos_Backend::system' => [
        'children' => [
            'Cosmos_Config::config' => [
                'label' => 'Settings',
                'sort' => 10,
                'children' => [
                    'Cosmos_Config::general' => ['label' => 'General', 'sort' => 10],
                    'Cosmos_Config::dev' => ['label' => 'Developer', 'sort' => 900],
                ],
            ],
        ],
    ],
];
