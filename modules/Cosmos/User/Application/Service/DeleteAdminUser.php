<?php

declare(strict_types=1);

namespace Cosmos\User\Application\Service;

use Cosmos\User\Domain\Exception\UserRuleViolation;
use Cosmos\User\Domain\Repository\AdminUserRepository;
use Cosmos\User\Domain\Repository\RoleRepository;

final readonly class DeleteAdminUser
{
    public function __construct(
        private AdminUserRepository $users,
        private RoleRepository $roles,
        private RoleCeiling $ceiling,
    ) {}

    public function handle(int $id, ?int $actingUserId): void
    {
        if ($id === $actingUserId) {
            throw UserRuleViolation::because('You cannot delete your own account.');
        }

        $user = $this->users->find($id);
        if ($user === null) {
            return;
        }

        if ($role = $this->roles->find($user->roleId())) {
            $this->ceiling->assertCovers($actingUserId, $role);
        }

        $isSuperuser = $user->isActive() && ($this->roles->find($user->roleId())?->grantsAll() ?? false);
        if ($isSuperuser && $this->users->countActiveSuperusers(exceptId: $id) === 0) {
            throw UserRuleViolation::because('The last active user with full access cannot be deleted.');
        }

        $this->users->delete($id);
    }
}
