<?php

declare(strict_types=1);

namespace Cosmos\User\Application\Service;

use Cosmos\User\Domain\Event\AdminUserSaved;
use Cosmos\User\Domain\Exception\InvalidAdminUser;
use Cosmos\User\Domain\Exception\UserRuleViolation;
use Cosmos\User\Domain\Model\AdminUser;
use Cosmos\User\Domain\Repository\AdminUserRepository;
use Cosmos\User\Domain\Repository\RoleRepository;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class SaveAdminUser
{
    public function __construct(
        private AdminUserRepository $users,
        private RoleRepository $roles,
        private Dispatcher $events,
        private RoleCeiling $ceiling,
    ) {}

    public function handle(AdminUserData $data, ?int $actingUserId = null): AdminUser
    {
        $role = $this->roles->find($data->roleId) ?? throw InvalidAdminUser::because('Selected role does not exist.');

        $this->ceiling->assertCovers($actingUserId, $role);

        if ($this->users->emailTaken($data->email, $data->id)) {
            throw InvalidAdminUser::because('Email :email is already used by another user.', ['email' => $data->email]);
        }
        if ($data->id === null && ($data->password === null || $data->password === '')) {
            throw InvalidAdminUser::because('A password is required for new users.');
        }

        if ($data->id === null) {
            $user = new AdminUser(null, $data->name, $data->email, $role->id, $data->active, $data->locale);
        } else {
            $user = $this->users->find($data->id) ?? throw InvalidAdminUser::because('User not found.');
            if ($current = $this->roles->find($user->roleId())) {
                $this->ceiling->assertCovers($actingUserId, $current);
            }
            $this->guardLastSuperuser($user, $data, $role->grantsAll());
            $user->rename($data->name);
            $user->changeEmail($data->email);
            $user->assignRole($role->id);
            $data->active ? $user->activate() : $user->deactivate();
            $user->setLocale($data->locale);
        }

        $saved = $this->users->save($user, $data->password ?: null);
        $this->events->dispatch(new AdminUserSaved($saved->id, $data->id === null));

        return $saved;
    }

    private function guardLastSuperuser(AdminUser $user, AdminUserData $data, bool $newRoleGrantsAll): void
    {
        $wasSuperuser = $user->isActive() && ($this->roles->find($user->roleId())?->grantsAll() ?? false);
        $staysSuperuser = $data->active && $newRoleGrantsAll;

        if ($wasSuperuser && ! $staysSuperuser && $this->users->countActiveSuperusers(exceptId: $user->id) === 0) {
            throw UserRuleViolation::because('This is the last active user with full access; it must stay active with a full-access role.');
        }
    }
}
