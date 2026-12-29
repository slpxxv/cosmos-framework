<?php

declare(strict_types=1);

namespace Cosmos\Translation\Domain\Repository;

use Cosmos\Translation\Domain\Model\Translation;

interface TranslationRepository
{
    /** @return array<string, string> translation by phrase */
    public function all(string $locale): array;

    public function save(Translation $translation): void;

    public function delete(string $locale, string $phrase): void;
}
