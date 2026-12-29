<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class IndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_columns_used_for_lookups_are_indexed(): void
    {
        $this->assertTrue(Schema::hasIndex('url_rewrites', ['redirect_to']));
        $this->assertTrue(Schema::hasIndex('admin_users', ['role_id']));
        $this->assertTrue(Schema::hasIndex('admin_users', ['last_login_at']));
    }
}
