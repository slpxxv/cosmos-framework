<?php

declare(strict_types=1);

namespace Cosmos\Config\Domain\Structure;

final readonly class Group
{
    /** @param array<string, Field> $fields */
    public function __construct(
        public string $id,
        public string $label,
        public int $sort,
        public string $comment,
        public array $fields,
        public bool $expanded = true,
    ) {}
}
