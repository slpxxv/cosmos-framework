<?php

use Cosmos\Framework\Translation\TranslationOverrides;
use Cosmos\Translation\Application\Service\CachedOverrides;
use Cosmos\Translation\Domain\Repository\TranslationRepository;
use Cosmos\Translation\Infrastructure\Persistence\EloquentTranslationRepository;

return [
    'singletons' => [
        TranslationRepository::class => EloquentTranslationRepository::class,
        TranslationOverrides::class => CachedOverrides::class,
    ],
];
