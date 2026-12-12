<?php

use Cosmos\Theme\Application\Source\AdminThemes;
use Cosmos\Theme\Application\Source\FrontendThemes;

return [
    'tabs' => [
        'content' => ['label' => 'Content', 'sort' => 20],
    ],
    'sections' => [
        'design' => [
            'label' => 'Design',
            'tab' => 'content',
            'sort' => 10,
            'acl' => 'Cosmos_Theme::design',
            'groups' => [
                'theme' => [
                    'label' => 'Themes',
                    'sort' => 10,
                    'comment' => 'Themes are read from themes/<area>/<Vendor>/<name>/theme.json.',
                    'fields' => [
                        'frontend' => ['label' => 'Storefront theme', 'type' => 'select', 'source' => FrontendThemes::class, 'sort' => 10],
                        'admin' => ['label' => 'Admin theme', 'type' => 'select', 'source' => AdminThemes::class, 'sort' => 20],
                    ],
                ],
                'head' => [
                    'label' => 'HTML head',
                    'sort' => 20,
                    'fields' => [
                        'default_title' => ['label' => 'Default page title', 'type' => 'text', 'sort' => 10, 'rules' => ['max:120']],
                        'title_prefix' => ['label' => 'Title prefix', 'type' => 'text', 'sort' => 20],
                        'title_suffix' => ['label' => 'Title suffix', 'type' => 'text', 'sort' => 30, 'placeholder' => '| Cosmos'],
                    ],
                ],
            ],
        ],
    ],
];
