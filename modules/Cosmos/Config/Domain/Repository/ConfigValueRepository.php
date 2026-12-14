<?php

declare(strict_types=1);

namespace Cosmos\Config\Domain\Repository;

use Cosmos\Config\Domain\Model\ConfigPath;
use Cosmos\Config\Domain\Model\Scope;

interface ConfigValueRepository
{
    /** @return array<string, ?string> */
    public function allIn(Scope $scope): array;

    public function find(ConfigPath $path, Scope $scope): ?string;

    public function has(ConfigPath $path, Scope $scope): bool;

    public function save(ConfigPath $path, Scope $scope, ?string $value): void;

    public function delete(ConfigPath $path, Scope $scope): void;
}
