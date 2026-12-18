<?php

return [
    'Cosmos_Backend::system' => ['children' => [
        'Cosmos_UrlRewrite::rewrites' => ['label' => 'URL rewrites', 'sort' => 70],
    ]],
];
