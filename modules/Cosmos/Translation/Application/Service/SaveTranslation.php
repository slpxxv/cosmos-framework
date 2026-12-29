<?php

declare(strict_types=1);

namespace Cosmos\Translation\Application\Service;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Translation\Domain\Model\Translation;
use Cosmos\Translation\Domain\Repository\TranslationRepository;
use Illuminate\Translation\Translator;

final readonly class SaveTranslation
{
    public function __construct(
        private TranslationRepository $translations,
        private CacheManager $cache,
        private Translator $translator,
    ) {}

    public function save(string $locale, string $phrase, string $value): void
    {
        $this->translations->save(Translation::write($locale, $phrase, $value));
        $this->refresh();
    }

    /** The text of the files is used again. */
    public function restore(string $locale, string $phrase): void
    {
        $this->translations->delete($locale, $phrase);
        $this->refresh();
    }

    /** Cached pages hold the old text, so they are flushed with the translations. */
    private function refresh(): void
    {
        $this->cache->flush('translations');
        $this->translator->setLoaded([]);
    }
}
