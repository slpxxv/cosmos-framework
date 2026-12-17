<?php

use Cosmos\Media\Domain\Repository\MediaRepository;
use Cosmos\Media\Domain\Repository\MediaStorage;
use Cosmos\Media\Infrastructure\Persistence\EloquentMediaRepository;
use Cosmos\Media\Infrastructure\Storage\DiskMediaStorage;

return [
    'singletons' => [
        MediaRepository::class => EloquentMediaRepository::class,
        MediaStorage::class => DiskMediaStorage::class,
    ],
];
