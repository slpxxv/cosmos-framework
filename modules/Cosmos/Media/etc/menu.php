<?php

return [
    'Cosmos_Media::content' => ['title' => 'Content', 'icon' => 'content', 'sort' => 40, 'acl' => null],
    'Cosmos_Media::library' => [
        'title' => 'Media library',
        'parent' => 'Cosmos_Media::content',
        'route' => 'admin.media.index',
        'sort' => 10,
    ],
];
