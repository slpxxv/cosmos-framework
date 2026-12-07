<?php

declare(strict_types=1);

namespace Cosmos\Framework\Acl;

final class AllowAll implements Authorization
{
    public function isAllowed(string $resource): bool
    {
        return true;
    }
}
