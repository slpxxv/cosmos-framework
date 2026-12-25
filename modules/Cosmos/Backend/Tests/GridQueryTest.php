<?php

declare(strict_types=1);

namespace Cosmos\Backend\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class GridQueryTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('arrayParameters')]
    public function test_an_array_instead_of_a_string_is_ignored(string $query): void
    {
        $this->signInAdmin();

        $this->get('/admin/users?'.$query)->assertOk()->assertSee('root@example.com');
    }

    public static function arrayParameters(): array
    {
        return [['q[]=x'], ['sort[]=x'], ['dir[]=x'], ['filter[email][]=x']];
    }
}
