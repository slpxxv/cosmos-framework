<?php

declare(strict_types=1);

namespace Cosmos\Config\Infrastructure\Persistence;

use Cosmos\Config\Domain\Model\ConfigPath;
use Cosmos\Config\Domain\Model\Scope;
use Cosmos\Config\Domain\Repository\ConfigValueRepository;
use Illuminate\Database\Eloquent\Builder;

final class EloquentConfigValueRepository implements ConfigValueRepository
{
    public function allIn(Scope $scope): array
    {
        return ConfigValueRecord::query()
            ->where(['scope' => $scope->type, 'scope_id' => $scope->id])
            ->pluck('value', 'path')
            ->all();
    }

    public function find(ConfigPath $path, Scope $scope): ?string
    {
        return $this->query($path, $scope)->value('value');
    }

    public function has(ConfigPath $path, Scope $scope): bool
    {
        return $this->query($path, $scope)->exists();
    }

    public function save(ConfigPath $path, Scope $scope, ?string $value): void
    {
        ConfigValueRecord::query()->updateOrCreate(
            ['scope' => $scope->type, 'scope_id' => $scope->id, 'path' => $path->value],
            ['value' => $value],
        );
    }

    public function delete(ConfigPath $path, Scope $scope): void
    {
        $this->query($path, $scope)->delete();
    }

    private function query(ConfigPath $path, Scope $scope): Builder
    {
        return ConfigValueRecord::query()->where(['scope' => $scope->type, 'scope_id' => $scope->id, 'path' => $path->value]);
    }
}
