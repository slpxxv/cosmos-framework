<?php

return [
    'sections' => [
        'seo' => [
            'label' => 'SEO',
            'tab' => 'content',
            'sort' => 20,
            'acl' => 'Cosmos_Seo::settings',
            'groups' => [
                'meta' => [
                    'label' => 'Canonical addresses',
                    'sort' => 10,
                    'fields' => [
                        'canonical' => ['label' => 'Add canonical links', 'type' => 'toggle', 'sort' => 10, 'comment' => 'Built from APP_URL.'],
                    ],
                ],
                'sitemap' => [
                    'label' => 'Sitemap',
                    'sort' => 20,
                    'fields' => [
                        'enabled' => ['label' => 'Publish sitemap.xml', 'type' => 'toggle', 'sort' => 10],
                    ],
                ],
                'robots' => [
                    'label' => 'robots.txt',
                    'sort' => 30,
                    'fields' => [
                        'content' => ['label' => 'Content', 'type' => 'textarea', 'sort' => 10, 'comment' => 'The sitemap line is added automatically. A file public/robots.txt takes precedence.'],
                    ],
                ],
            ],
        ],
    ],
];
