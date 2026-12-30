<?php

declare(strict_types=1);

namespace Cosmos\User\Application\Service;

use Cosmos\User\Application\Acl\AclTree;
use Cosmos\User\Domain\Exception\InvalidRole;
use Cosmos\User\Domain\Exception\UserRuleViolation;
use Cosmos\User\Domain\Model\Role;
use Cosmos\User\Domain\Repository\AdminUserRepository;
use Cosmos\User\Domain\Repository\RoleRepository;

final readonly class SaveRole
{
    public function __construct(
        private RoleRepository $roles,
        private AdminUserRepository $users,
        private AclTree $acl,
        private RoleCeiling $ceiling,
    ) {}

    /**
     * @param  list<string>  $resources
     */
    public function handle(?int $id, string $name, bool $allResources, array $resources, ?int $actingUserId = null): Role
    {
        $existing = $this->roles->findByName(trim($name));
        if ($existing !== null && $existing->id !== $id) {
            throw InvalidRole::because('A role named ":name" already exists.', ['name' => $name]);
        }

        $role = $id === null ? new Role(null, $name) : ($this->roles->find($id) ?? throw InvalidRole::because('Role not found.'));
        if ($id !== null) {
            $this->ceiling->assertCovers($actingUserId, $role);
        }
        $role->rename($name);

        if ($id !== null && $role->grantsAll() && ! $allResources
            && $this->roles->countUsers($id) > 0 && $this->users->countActiveSuperusers(exceptRoleId: $id) === 0) {
            throw UserRuleViolation::because('At least one active user must keep a role with all resources.');
        }

        $role->grant($allResources, array_values(array_intersect($resources, $this->acl->ids())));

        $this->ceiling->assertCovers($actingUserId, $role);

        return $this->roles->save($role);
    }
}
