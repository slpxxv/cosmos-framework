<?php

declare(strict_types=1);

namespace Cosmos\User\Application\Service;

use Cosmos\User\Domain\Exception\UserRuleViolation;
use Cosmos\User\Domain\Repository\RoleRepository;

final readonly class DeleteRole
{
    public function __construct(
        private RoleRepository $roles,
        private RoleCeiling $ceiling,
    ) {}

    public function handle(int $id, ?int $actingUserId = null): void
    {
        if ($role = $this->roles->find($id)) {
            $this->ceiling->assertCovers($actingUserId, $role);
        }

        $count = $this->roles->countUsers($id);
        if ($count > 0) {
            throw UserRuleViolation::because('The role is assigned to :count user(s); reassign them first.', ['count' => $count]);
        }
        $this->roles->delete($id);
    }
}
