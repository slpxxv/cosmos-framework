<?php

return [
    'Cosmos_Backend::system' => [
        'children' => [
            'Cosmos_Config::config' => [
                'children' => [
                    'Cosmos_Seo::settings' => ['label' => 'SEO', 'sort' => 30],
                ],
            ],
        ],
    ],
];
