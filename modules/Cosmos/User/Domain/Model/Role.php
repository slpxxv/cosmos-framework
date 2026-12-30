<?php

declare(strict_types=1);

namespace Cosmos\User\Domain\Model;

use Cosmos\User\Domain\Exception\InvalidRole;

final class Role
{
    /** @param list<string> $resources */
    public function __construct(
        public readonly ?int $id,
        private string $name,
        private bool $allResources = false,
        private array $resources = [],
    ) {
        $this->rename($name);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function rename(string $name): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 64) {
            throw InvalidRole::because('Role name must be 1–64 characters long.');
        }
        $this->name = $name;
    }

    public function grantsAll(): bool
    {
        return $this->allResources;
    }

    /** @return list<string> */
    public function resources(): array
    {
        return $this->resources;
    }

    public function covers(self $other): bool
    {
        if ($this->allResources) {
            return true;
        }

        return ! $other->allResources && array_diff($other->resources, $this->resources) === [];
    }

    /** @param list<string> $resources */
    public function grant(bool $all, array $resources): void
    {
        $this->allResources = $all;
        $this->resources = $all ? [] : array_values(array_unique($resources));
    }

    public function allows(string $resource): bool
    {
        return $this->allResources || in_array($resource, $this->resources, true);
    }

    /** @return array{id: mixed, name: mixed, all_resources: mixed, resources: mixed} */
    public function snapshot(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'all_resources' => $this->allResources,
            'resources' => $this->resources,
        ];
    }

    /** @param array{id: mixed, name: mixed, all_resources: mixed, resources: mixed} $data */
    public static function fromSnapshot(array $data): self
    {
        $model = new \ReflectionClass(self::class)->newInstanceWithoutConstructor();
        $model->id = $data['id'];
        $model->name = $data['name'];
        $model->allResources = $data['all_resources'];
        $model->resources = $data['resources'];

        return $model;
    }
}
