<?php

declare(strict_types=1);

namespace Cosmos\User\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class InstallTest extends TestCase
{
    use RefreshDatabase;

    public function test_install_creates_the_first_administrator_once(): void
    {
        $options = ['--admin-email' => 'first@example.com', '--admin-password' => 'password123', '--no-interaction' => true];

        $this->artisan('cosmos:install', $options)->assertSuccessful();
        $this->artisan('cosmos:install', ['--admin-email' => 'second@example.com'] + $options)->assertSuccessful();

        $this->assertDatabaseHas('admin_users', ['email' => 'first@example.com']);
        $this->assertDatabaseMissing('admin_users', ['email' => 'second@example.com']);
    }
}
