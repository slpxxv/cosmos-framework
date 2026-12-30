<?php

declare(strict_types=1);

namespace Cosmos\Backend\Tests;

use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class GridSearchTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('searches')]
    public function test_search_ignores_case_and_treats_wildcards_literally(string $query): void
    {
        $this->signInAdmin();
        $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Anna_Newton', 'anna@example.com', 1, true, 'password123'));

        $this->get('/admin/users?'.$query)->assertOk()->assertSee('anna@example.com');
    }

    public static function searches(): array
    {
        return [['q=ANNA'], ['filter[email]=ANNA'], ['q=a_N']];
    }
}
