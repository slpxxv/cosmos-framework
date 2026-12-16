<?php

declare(strict_types=1);

namespace Cosmos\User\Application\Acl;

use Cosmos\Framework\Acl\Authorization;
use Cosmos\User\Domain\Model\Role;
use Cosmos\User\Domain\Repository\RoleRepository;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Contracts\Auth\Factory as Auth;

final class AdminAuthorization implements Authorization
{
    private ?Role $role = null;

    private ?int $roleUserId = null;

    public function __construct(
        private readonly Auth $auth,
        private readonly RoleRepository $roles,
    ) {}

    public function isAllowed(string $resource): bool
    {
        $user = $this->auth->guard('admin')->user();
        if (! $user instanceof AdminUserRecord || ! $user->is_active) {
            return false;
        }

        if ($this->roleUserId !== $user->id) {
            $this->role = $this->roles->find((int) $user->role_id);
            $this->roleUserId = $user->id;
        }

        return $this->role?->allows($resource) ?? false;
    }
}
