<?php

declare(strict_types=1);

namespace Cosmos\Backend\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GridExtensionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_module_adds_a_column_to_another_modules_grid(): void
    {
        $this->useFixtureModules('grid');

        $this->signInAdmin();

        $this->get('/admin/users')->assertOk()->assertSee('root@example.com')->assertSee('External reference');
    }
}
