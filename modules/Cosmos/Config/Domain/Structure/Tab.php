<?php

declare(strict_types=1);

namespace Cosmos\Config\Domain\Structure;

final readonly class Tab
{
    /** @param array<string, Section> $sections */
    public function __construct(
        public string $id,
        public string $label,
        public int $sort,
        public array $sections,
    ) {}
}
