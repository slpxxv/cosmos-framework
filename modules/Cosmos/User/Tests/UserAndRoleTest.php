<?php

declare(strict_types=1);

namespace Cosmos\User\Tests;

use Cosmos\Framework\Acl\Authorization;
use Cosmos\User\Application\Acl\AclTree;
use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\DeleteAdminUser;
use Cosmos\User\Application\Service\DeleteRole;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Application\Service\SaveRole;
use Cosmos\User\Domain\Exception\UserRuleViolation;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class UserAndRoleTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $email, int $roleId = 1, bool $active = true): int
    {
        return $this->app->make(SaveAdminUser::class)->handle(
            new AdminUserData(null, 'Test', $email, $roleId, $active, 'secret-pass')
        )->id;
    }

    public function test_acl_tree_merges_module_declarations(): void
    {
        $ids = $this->app->make(AclTree::class)->ids();

        $this->assertContains('Cosmos_Config::general', $ids);
        $this->assertContains('Cosmos_Theme::design', $ids, 'Theme adds a child to a node declared by Config');
        $this->assertContains('Cosmos_User::roles_manage', $ids);
    }

    public function test_authorization_follows_role_resources(): void
    {
        $editor = $this->app->make(SaveRole::class)->handle(null, 'Editors', false, ['Cosmos_Config::general', 'Not_Declared::x']);
        $this->assertSame(['Cosmos_Config::general'], $editor->resources(), 'undeclared resources are dropped');

        $this->actingAs(AdminUserRecord::find($this->createUser('ed@example.com', $editor->id)), 'admin');
        $acl = $this->app->make(Authorization::class);

        $this->assertTrue($acl->isAllowed('Cosmos_Config::general'));
        $this->assertFalse($acl->isAllowed('Cosmos_Config::dev'));
    }

    public function test_last_superuser_cannot_be_deactivated_or_deleted(): void
    {
        $id = $this->createUser('root@example.com');

        try {
            $this->app->make(SaveAdminUser::class)->handle(new AdminUserData($id, 'Root', 'root@example.com', 1, active: false));
            $this->fail('Deactivating the last superuser must fail.');
        } catch (UserRuleViolation) {
        }

        $this->expectException(UserRuleViolation::class);
        $this->app->make(DeleteAdminUser::class)->handle($id, actingUserId: null);
    }

    public function test_role_in_use_cannot_be_deleted(): void
    {
        $this->createUser('root@example.com');

        $this->expectException(UserRuleViolation::class);
        $this->app->make(DeleteRole::class)->handle(1);
    }

    public function test_full_access_cannot_be_removed_from_the_only_superuser_role(): void
    {
        $this->createUser('root@example.com');

        $this->expectException(UserRuleViolation::class);
        $this->app->make(SaveRole::class)->handle(1, 'Administrators', false, []);
    }
}
