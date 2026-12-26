<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;

/** Admins have the password "password123"; role 1 is the superuser role. */
trait CreatesAdmins
{
    protected function createAdmin(string $email = 'root@example.com', int $roleId = 1, string $name = 'Root'): AdminUserRecord
    {
        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, $name, $email, $roleId, true, 'password123'));

        return AdminUserRecord::findOrFail($user->id);
    }

    protected function signInAdmin(string $email = 'root@example.com', int $roleId = 1): AdminUserRecord
    {
        $admin = $this->createAdmin($email, $roleId);
        $this->actingAs($admin, 'admin');

        return $admin;
    }
}
