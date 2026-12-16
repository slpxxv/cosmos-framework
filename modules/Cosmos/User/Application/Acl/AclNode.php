<?php

declare(strict_types=1);

namespace Cosmos\User\Application\Acl;

final readonly class AclNode
{
    /** @param array<string, AclNode> $children */
    public function __construct(
        public string $id,
        public string $label,
        public int $sort,
        public array $children = [],
    ) {}
}
