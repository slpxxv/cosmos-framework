<?php

return [
    'Cosmos_Backend::system' => [
        'children' => [
            'Cosmos_Config::config' => [
                'children' => [
                    'Cosmos_Theme::design' => ['label' => 'Design', 'sort' => 20],
                ],
            ],
        ],
    ],
];
