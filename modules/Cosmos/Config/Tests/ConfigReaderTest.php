<?php

declare(strict_types=1);

namespace Cosmos\Config\Tests;

use Cosmos\Config\Application\Service\ConfigReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class ConfigReaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_error_does_not_cache_the_defaults(): void
    {
        DB::table('config_values')->insert(['scope' => 'default', 'scope_id' => '0', 'path' => 'general/site/name', 'value' => 'Mine']);
        $reader = $this->app->make(ConfigReader::class);
        // The application may have read the settings while booting
        Cache::flush();
        $reader->forget();

        Schema::rename('config_values', 'config_values_away');
        // A failed query aborts the whole transaction on PostgreSQL, so isolate it in a savepoint
        DB::beginTransaction();
        $this->assertSame('Cosmos', $reader->getValue('general/site/name'));
        DB::rollBack();

        Schema::rename('config_values_away', 'config_values');
        $this->assertSame('Mine', $reader->getValue('general/site/name'));
    }
}
