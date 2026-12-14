<?php

declare(strict_types=1);

namespace Cosmos\Config\Domain\Structure;

final readonly class Section
{
    /** @param array<string, Group> $groups */
    public function __construct(
        public string $id,
        public string $label,
        public string $tab,
        public int $sort,
        public string $acl,
        public array $groups,
    ) {}

    /** @return iterable<Field> */
    public function fields(): iterable
    {
        foreach ($this->groups as $group) {
            yield from $group->fields;
        }
    }
}
