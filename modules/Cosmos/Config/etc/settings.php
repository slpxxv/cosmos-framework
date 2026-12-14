<?php

use Cosmos\Config\Application\Source\Locales;
use Cosmos\Config\Application\Source\Timezones;

return [
    'tabs' => [
        'general' => ['label' => 'General', 'sort' => 10],
        'advanced' => ['label' => 'Advanced', 'sort' => 900],
    ],
    'sections' => [
        'general' => [
            'label' => 'General',
            'tab' => 'general',
            'sort' => 10,
            'acl' => 'Cosmos_Config::general',
            'groups' => [
                'site' => [
                    'label' => 'Site',
                    'sort' => 10,
                    'fields' => [
                        'name' => ['label' => 'Site name', 'type' => 'text', 'sort' => 10, 'rules' => ['required', 'max:120']],
                        'email' => ['label' => 'Contact email', 'type' => 'email', 'sort' => 20, 'comment' => 'Used as the sender of system emails.'],
                    ],
                ],
                'locale' => [
                    'label' => 'Locale',
                    'sort' => 20,
                    'fields' => [
                        'code' => ['label' => 'Language', 'type' => 'select', 'source' => Locales::class, 'sort' => 10],
                        'timezone' => ['label' => 'Timezone', 'type' => 'select', 'source' => Timezones::class, 'sort' => 20],
                    ],
                ],
            ],
        ],
        'dev' => [
            'label' => 'Developer',
            'tab' => 'advanced',
            'sort' => 100,
            'acl' => 'Cosmos_Config::dev',
            'groups' => [
                'debug' => [
                    'label' => 'Debug',
                    'sort' => 10,
                    'comment' => 'Template hints outline every block with its name and template file.',
                    'fields' => [
                        'template_hints_frontend' => ['label' => 'Template hints (storefront)', 'type' => 'toggle', 'sort' => 10],
                        'template_hints_admin' => ['label' => 'Template hints (admin)', 'type' => 'toggle', 'sort' => 20],
                    ],
                ],
            ],
        ],
    ],
];
