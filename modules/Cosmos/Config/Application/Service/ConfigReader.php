<?php

declare(strict_types=1);

namespace Cosmos\Config\Application\Service;

use Cosmos\Config\Application\Processor\ProcessorResolver;
use Cosmos\Config\Domain\Model\Scope;
use Cosmos\Config\Domain\Repository\ConfigValueRepository;
use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Framework\Module\ModuleRegistry;
use Illuminate\Contracts\Config\Repository as AppConfig;
use Illuminate\Database\QueryException;

final class ConfigReader implements ScopeConfig
{
    /** @var array<string, array<string, mixed>> */
    private array $loaded = [];

    public function __construct(
        private readonly ConfigValueRepository $repository,
        private readonly ModuleRegistry $modules,
        private readonly CacheManager $cache,
        private readonly StructureBuilder $structure,
        private readonly ProcessorResolver $processors,
        private readonly AppConfig $appConfig,
    ) {}

    public function getValue(string $path, string $scope = self::SCOPE_DEFAULT, ?string $scopeId = null): mixed
    {
        $values = $this->scopeValues(new Scope($scope, $scopeId ?? '0'));

        return $values[$path] ?? null;
    }

    public function isSetFlag(string $path, string $scope = self::SCOPE_DEFAULT, ?string $scopeId = null): bool
    {
        return (bool) $this->getValue($path, $scope, $scopeId);
    }

    public function defaults(): array
    {
        return array_replace(
            array_merge([], ...array_values($this->modules->collect('config.php'))),
            (array) $this->appConfig->get('cosmos.settings', []),
        );
    }

    public function forget(): void
    {
        $this->loaded = [];
    }

    /** @return array<string, mixed> */
    private function scopeValues(Scope $scope): array
    {
        if (isset($this->loaded[$scope->key()])) {
            return $this->loaded[$scope->key()];
        }

        try {
            return $this->loaded[$scope->key()] = $this->cache->remember('config', 'scope:'.$scope->key(), fn () => $this->readValues($scope));
        } catch (QueryException) {
            return $this->defaults();
        }
    }

    /** @return array<string, mixed> */
    private function readValues(Scope $scope): array
    {
        $values = $this->defaults();
        $stored = $this->repository->allIn(Scope::default());

        if (! $scope->isDefault()) {
            $stored = array_replace($stored, $this->repository->allIn($scope));
        }

        foreach ($stored as $path => $raw) {
            $field = $this->structure->get()->field($path);
            $values[$path] = $field !== null ? $this->processors->for($field)->afterLoad($raw, $field) : $raw;
        }

        return $values;
    }
}
