<?php

declare(strict_types=1);

namespace Cosmos\Framework\Translation;

use DomainException;

/**
 * A broken rule that is shown to the user. The message stays English, for logs and
 * the console; translated() gives it in the language of the request.
 *
 * Create one with because('Text with :name.', ['name' => $value]), with the text written
 * out, so it is listed among the phrases to translate.
 *
 * @phpstan-consistent-constructor
 */
abstract class TranslatableException extends DomainException
{
    private string $phrase;

    /** @var array<string, string|int> */
    private array $replace = [];

    /** @param array<string, string|int> $replace */
    public static function because(string $phrase, array $replace = []): static
    {
        $exception = new static(self::fill($phrase, $replace));
        $exception->phrase = $phrase;
        $exception->replace = $replace;

        return $exception;
    }

    public function translated(): string
    {
        return isset($this->phrase) ? (string) __($this->phrase, $this->replace) : $this->getMessage();
    }

    /** @param array<string, string|int> $replace */
    private static function fill(string $phrase, array $replace): string
    {
        $pairs = [];
        foreach ($replace as $name => $value) {
            $pairs[':'.$name] = (string) $value;
        }

        return strtr($phrase, $pairs);
    }
}
