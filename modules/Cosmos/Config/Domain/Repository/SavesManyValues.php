<?php

declare(strict_types=1);

namespace Cosmos\Config\Domain\Repository;

use Cosmos\Config\Domain\Model\Scope;

/**
 * A repository that stores several values of a scope at once.
 */
interface SavesManyValues
{
    /** @param array<string, ?string> $values keyed by path */
    public function saveMany(Scope $scope, array $values): void;
}
