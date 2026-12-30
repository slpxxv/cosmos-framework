<?php

declare(strict_types=1);

namespace Cosmos\Framework\Translation;

final class NoOverrides implements TranslationOverrides
{
    public function forLocale(string $locale): array
    {
        return [];
    }
}
