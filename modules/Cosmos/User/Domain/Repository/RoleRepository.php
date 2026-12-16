<?php

declare(strict_types=1);

namespace Cosmos\User\Domain\Repository;

use Cosmos\User\Domain\Model\Role;

interface RoleRepository
{
    public function find(int $id): ?Role;

    public function findByName(string $name): ?Role;

    public function save(Role $role): Role;

    public function delete(int $id): void;

    public function countUsers(int $roleId): int;
}
