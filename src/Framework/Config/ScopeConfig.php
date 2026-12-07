<?php

declare(strict_types=1);

namespace Cosmos\Framework\Config;

interface ScopeConfig
{
    public const string SCOPE_DEFAULT = 'default';

    public function getValue(string $path, string $scope = self::SCOPE_DEFAULT, ?string $scopeId = null): mixed;

    public function isSetFlag(string $path, string $scope = self::SCOPE_DEFAULT, ?string $scopeId = null): bool;
}
