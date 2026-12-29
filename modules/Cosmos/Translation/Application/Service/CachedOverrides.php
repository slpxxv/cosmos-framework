<?php

declare(strict_types=1);

namespace Cosmos\Translation\Application\Service;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Translation\TranslationOverrides;
use Cosmos\Translation\Domain\Repository\TranslationRepository;
use Illuminate\Contracts\Container\Container;
use Throwable;

/** The saved translations of a locale, read at once and cached. */
final readonly class CachedOverrides implements TranslationOverrides
{
    public function __construct(private Container $container) {}

    public function forLocale(string $locale): array
    {
        try {
            return $this->container->make(CacheManager::class)->remember(
                'translations',
                $locale,
                fn () => $this->container->make(TranslationRepository::class)->all($locale),
            );
        } catch (Throwable) {
            // Without a database or a cache, for example on an error page, the files are used.
            return [];
        }
    }
}
