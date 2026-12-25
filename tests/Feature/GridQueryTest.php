<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class GridQueryTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('arrayParameters')]
    public function test_an_array_instead_of_a_string_is_ignored(string $query): void
    {
        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');

        $this->get('/admin/users?'.$query)->assertOk()->assertSee('root@example.com');
    }

    public static function arrayParameters(): array
    {
        return [['q[]=x'], ['sort[]=x'], ['dir[]=x'], ['filter[email][]=x']];
    }
}
