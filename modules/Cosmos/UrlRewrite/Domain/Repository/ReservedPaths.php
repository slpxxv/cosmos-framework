<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\Domain\Repository;

interface ReservedPaths
{
    public function isReserved(string $path): bool;
}
