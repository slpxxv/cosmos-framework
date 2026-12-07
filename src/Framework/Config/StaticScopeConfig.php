<?php

declare(strict_types=1);

namespace Cosmos\Framework\Config;

use Cosmos\Framework\Module\ModuleRegistry;
use Illuminate\Contracts\Config\Repository;

final class StaticScopeConfig implements ScopeConfig
{
    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function __construct(
        private readonly Repository $config,
        private readonly ModuleRegistry $modules,
    ) {}

    public function getValue(string $path, string $scope = self::SCOPE_DEFAULT, ?string $scopeId = null): mixed
    {
        $this->values ??= array_replace(
            array_merge([], ...array_values($this->modules->collect('config.php'))),
            (array) $this->config->get('cosmos.settings', []),
        );

        return $this->values[$path] ?? null;
    }

    public function isSetFlag(string $path, string $scope = self::SCOPE_DEFAULT, ?string $scopeId = null): bool
    {
        return (bool) $this->getValue($path, $scope, $scopeId);
    }
}
