<?php

declare(strict_types=1);

namespace Cosmos\User\Application\Service;

use Cosmos\User\Domain\Exception\UserRuleViolation;
use Cosmos\User\Domain\Model\Role;
use Cosmos\User\Domain\Repository\AdminUserRepository;
use Cosmos\User\Domain\Repository\RoleRepository;

final readonly class RoleCeiling
{
    public function __construct(
        private AdminUserRepository $users,
        private RoleRepository $roles,
    ) {}

    public function assertCovers(?int $actingUserId, Role $role): void
    {
        if ($actingUserId === null) {
            return;
        }

        $actor = $this->users->find($actingUserId);
        $actorRole = $actor?->isActive() ? $this->roles->find($actor->roleId()) : null;

        if (! $actorRole?->covers($role)) {
            throw UserRuleViolation::because('You cannot manage access that exceeds your own.');
        }
    }
}
