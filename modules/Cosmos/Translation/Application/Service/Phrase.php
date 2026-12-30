<?php

declare(strict_types=1);

namespace Cosmos\Translation\Application\Service;

/** One phrase in one language, as listed in the administration. */
final readonly class Phrase
{
    public string $id;

    public function __construct(
        public string $key,
        public string $source,
        public ?string $file,
        public ?string $custom,
        public bool $missing,
    ) {
        $this->id = hash('sha256', $key);
    }

    public function text(): ?string
    {
        return $this->custom ?? $this->file;
    }
}
