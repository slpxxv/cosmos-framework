<?php

declare(strict_types=1);

namespace Cosmos\Translation\Domain\Model;

use Cosmos\Translation\Domain\Exception\InvalidTranslation;

/** The text shown instead of a phrase in one language. */
final readonly class Translation
{
    public const int LIMIT = 10000;

    private function __construct(
        public string $locale,
        public string $phrase,
        public string $value,
    ) {}

    public static function write(string $locale, string $phrase, string $value): self
    {
        $value = str_replace("\r\n", "\n", $value);
        if (trim($value) === '' || mb_strlen($value) > self::LIMIT) {
            throw InvalidTranslation::because('A translation needs a text of up to :count characters.', ['count' => self::LIMIT]);
        }

        return new self($locale, $phrase, $value);
    }
}
