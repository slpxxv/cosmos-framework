<?php

use Cosmos\UrlRewrite\Domain\Repository\ReservedPaths;
use Cosmos\UrlRewrite\Domain\Repository\UrlRewriteRepository;
use Cosmos\UrlRewrite\Infrastructure\Persistence\EloquentUrlRewriteRepository;
use Cosmos\UrlRewrite\Infrastructure\Routing\RouterReservedPaths;

return [
    'singletons' => [
        UrlRewriteRepository::class => EloquentUrlRewriteRepository::class,
        ReservedPaths::class => RouterReservedPaths::class,
    ],
];
