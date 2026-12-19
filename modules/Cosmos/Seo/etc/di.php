<?php

use Cosmos\Framework\View\CanonicalUrl;
use Cosmos\Seo\Infrastructure\Url\RequestCanonicalUrl;

return [
    'singletons' => [
        CanonicalUrl::class => RequestCanonicalUrl::class,
    ],
];
