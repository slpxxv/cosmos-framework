<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

final class InstallationTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_and_admin_sign_in_respond(): void
    {
        $this->withoutVite();
        config(['inertia.ssr.enabled' => false]);

        $this->get('/')->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->get('/admin/login')->assertOk();
    }
}
