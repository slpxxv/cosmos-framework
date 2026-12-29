<?php

declare(strict_types=1);

namespace Cosmos\Translation\Infrastructure\Persistence;

use Cosmos\Translation\Domain\Model\Translation;
use Cosmos\Translation\Domain\Repository\TranslationRepository;

final class EloquentTranslationRepository implements TranslationRepository
{
    public function all(string $locale): array
    {
        return TranslationRecord::query()->where('locale', $locale)->pluck('value', 'phrase')->all();
    }

    public function save(Translation $translation): void
    {
        TranslationRecord::query()->updateOrCreate(
            ['locale' => $translation->locale, 'phrase_hash' => hash('sha256', $translation->phrase)],
            ['phrase' => $translation->phrase, 'value' => $translation->value],
        );
    }

    public function delete(string $locale, string $phrase): void
    {
        TranslationRecord::query()->where(['locale' => $locale, 'phrase_hash' => hash('sha256', $phrase)])->delete();
    }
}
