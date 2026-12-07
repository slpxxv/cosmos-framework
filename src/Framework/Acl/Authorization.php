<?php

declare(strict_types=1);

namespace Cosmos\Framework\Acl;

interface Authorization
{
    public function isAllowed(string $resource): bool;
}
