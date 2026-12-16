<?php

declare(strict_types=1);

namespace Cosmos\User\Domain\Repository;

use Cosmos\User\Domain\Model\AdminUser;

interface AdminUserRepository
{
    public function find(int $id): ?AdminUser;

    public function emailTaken(string $email, ?int $exceptId = null): bool;

    public function save(AdminUser $user, ?string $plainPassword = null): AdminUser;

    public function delete(int $id): void;

    public function countActiveSuperusers(?int $exceptId = null, ?int $exceptRoleId = null): int;
}
