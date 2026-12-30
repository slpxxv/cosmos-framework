<?php

declare(strict_types=1);

namespace Cosmos\Framework\Translation;

/** Texts that replace those of the translation files. */
interface TranslationOverrides
{
    /**
     * Called once per locale and request. Must not throw: error pages translate without a database.
     *
     * @return array<string, string> translation by phrase
     */
    public function forLocale(string $locale): array;
}
