<?php

declare(strict_types=1);

namespace Cosmos\User\Infrastructure\Persistence;

use Cosmos\User\Domain\Model\Role;
use Cosmos\User\Domain\Repository\RoleRepository;
use Illuminate\Support\Arr;

final class EloquentRoleRepository implements RoleRepository
{
    public function find(int $id): ?Role
    {
        $record = RoleRecord::query()->find($id);

        return $record ? $this->toDomain($record) : null;
    }

    public function findByName(string $name): ?Role
    {
        $record = RoleRecord::query()->where('name', $name)->first();

        return $record ? $this->toDomain($record) : null;
    }

    public function save(Role $role): Role
    {
        $record = $role->id !== null ? RoleRecord::query()->findOrFail($role->id) : new RoleRecord;
        $record->fill(Arr::except($role->snapshot(), 'id'))->save();

        return $this->toDomain($record);
    }

    public function delete(int $id): void
    {
        RoleRecord::query()->whereKey($id)->delete();
    }

    public function countUsers(int $roleId): int
    {
        return AdminUserRecord::query()->where('role_id', $roleId)->count();
    }

    private function toDomain(RoleRecord $record): Role
    {
        return Role::fromSnapshot([
            'id' => $record->id,
            'name' => $record->name,
            'all_resources' => $record->all_resources,
            'resources' => $record->resources ?? [],
        ]);
    }
}
