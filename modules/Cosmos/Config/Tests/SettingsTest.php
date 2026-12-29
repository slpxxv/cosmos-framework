<?php

declare(strict_types=1);

namespace Cosmos\Config\Tests;

use Cosmos\Config\Application\Service\SaveSettings;
use Cosmos\Config\Domain\Event\SettingsSaved;
use Cosmos\Config\Domain\Model\Scope;
use Cosmos\Config\Infrastructure\Persistence\ConfigValueRecord;
use Cosmos\Framework\Config\ScopeConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function config(): ScopeConfig
    {
        $config = $this->app->make(ScopeConfig::class);
        $config->forget();

        return $config;
    }

    public function test_module_defaults_are_returned_without_stored_values(): void
    {
        $this->assertSame('Cosmos', $this->config()->getValue('general/site/name'));
        $this->assertFalse($this->config()->isSetFlag('dev/debug/template_hints_admin'));
    }

    public function test_saving_overrides_default_and_dispatches_event(): void
    {
        Event::fake([SettingsSaved::class]);

        $changed = $this->app->make(SaveSettings::class)->handle('general', [
            'site/name' => 'Orbit',
            'locale/code' => 'pl',
            'unknown/field' => 'ignored',
        ]);

        $this->assertSame(['general/site/name', 'general/locale/code'], $changed);
        $this->assertSame('Orbit', $this->config()->getValue('general/site/name'));
        Event::assertDispatched(SettingsSaved::class, fn (SettingsSaved $e) => $e->section === 'general');
    }

    public function test_fields_are_read_and_written_in_one_query_each(): void
    {
        $save = $this->app->make(SaveSettings::class);
        $save->handle('general', ['site/name' => 'Old']);
        DB::enableQueryLog();

        $changed = $save->handle('general', ['site/name' => 'Orbit', 'locale/code' => 'pl', 'locale/timezone' => 'UTC']);

        $this->assertSame(['general/site/name', 'general/locale/code', 'general/locale/timezone'], $changed);
        $queries = array_filter(DB::getQueryLog(), fn (array $q) => str_contains($q['query'], 'config_values'));
        $this->assertCount(2, $queries);
        $this->assertSame(3, ConfigValueRecord::query()->count());
        $this->assertSame('Orbit', $this->config()->getValue('general/site/name'));
        $this->assertSame([], $save->handle('general', ['site/name' => 'Orbit', 'locale/code' => 'pl']));
    }

    public function test_inherit_removes_stored_value(): void
    {
        $save = $this->app->make(SaveSettings::class);
        $save->handle('general', ['site/name' => 'Orbit']);
        $save->handle('general', [], ['site/name']);

        $this->assertSame('Cosmos', $this->config()->getValue('general/site/name'));
        $this->assertSame(0, ConfigValueRecord::query()->count());
    }

    public function test_validation_uses_field_rules_and_options(): void
    {
        $this->expectException(ValidationException::class);

        $this->app->make(SaveSettings::class)->handle('general', ['site/name' => '', 'locale/code' => 'xx']);
    }

    public function test_toggle_values_are_booleans(): void
    {
        $this->app->make(SaveSettings::class)->handle('dev', ['debug/template_hints_admin' => '1']);

        $this->assertTrue($this->config()->getValue('dev/debug/template_hints_admin'));
    }

    public function test_scoped_value_falls_back_to_default_scope(): void
    {
        $save = $this->app->make(SaveSettings::class);
        $save->handle('general', ['site/name' => 'Global']);
        $save->handle('general', ['locale/code' => 'de'], [], new Scope('site', '2'));

        $this->assertSame('Global', $this->config()->getValue('general/site/name', 'site', '2'));
        $this->assertSame('de', $this->config()->getValue('general/locale/code', 'site', '2'));
        $this->assertSame('en', $this->config()->getValue('general/locale/code'));
    }
}
