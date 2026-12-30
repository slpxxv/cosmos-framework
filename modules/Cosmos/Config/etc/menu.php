<?php

use Cosmos\Config\UI\Menu\SettingsSections;

return [
    // One link per settings section the administrator may open
    'Cosmos_Config::config' => [
        'title' => 'Settings',
        'parent' => 'Cosmos_Backend::system_configuration',
        'provider' => SettingsSections::class,
        'sort' => 10,
    ],
];
