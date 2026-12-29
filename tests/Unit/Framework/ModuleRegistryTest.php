<?php

declare(strict_types=1);

namespace Tests\Unit\Framework;

use Cosmos\Framework\Module\DependencySorter;
use Cosmos\Framework\Module\ModuleDefinition;
use Cosmos\Framework\Module\ModuleException;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleState;
use PHPUnit\Framework\TestCase;

final class ModuleRegistryTest extends TestCase
{
    private string $stateFile;

    protected function setUp(): void
    {
        $this->stateFile = sys_get_temp_dir().'/cosmos-modules-'.uniqid().'.php';
    }

    protected function tearDown(): void
    {
        @unlink($this->stateFile);
    }

    private function registry(): ModuleRegistry
    {
        return new ModuleRegistry(dirname(__DIR__, 2).'/Fixtures/modules', new ModuleState($this->stateFile));
    }

    public function test_modules_are_sorted_by_sequence(): void
    {
        $this->assertSame(['Acme_Base', 'Acme_Shop', 'Acme_Blog'], array_keys($this->registry()->enabled()));
    }

    public function test_manifest_defaults(): void
    {
        $shop = $this->registry()->get('Acme_Shop');

        $this->assertSame('Acme\\Shop', $shop->namespace);
        $this->assertSame('1.0.0', $shop->version);
    }

    public function test_disabling_a_dependency_breaks_dependents(): void
    {
        new ModuleState($this->stateFile)->write(['Acme_Shop' => false]);

        $this->expectException(ModuleException::class);
        $this->registry()->enabled();
    }

    public function test_disabled_leaf_module_is_skipped(): void
    {
        new ModuleState($this->stateFile)->write(['Acme_Blog' => false]);
        $registry = $this->registry();

        $this->assertSame(['Acme_Base', 'Acme_Shop'], array_keys($registry->enabled()));
        $this->assertTrue($registry->has('Acme_Blog'));
        $this->assertSame(['Acme_Shop', 'Acme_Blog'], $registry->dependentsOf('Acme_Base'));
    }

    public function test_collect_reads_etc_files(): void
    {
        $this->assertSame(['Acme_Shop' => ['shop' => true]], $this->registry()->collect('sample.php'));
    }

    public function test_cycles_are_reported(): void
    {
        $a = new ModuleDefinition('A_A', 'A', 'A', 'A\\A', '/a', '1', '', ['B_B']);
        $b = new ModuleDefinition('B_B', 'B', 'B', 'B\\B', '/b', '1', '', ['A_A']);

        $this->expectExceptionMessage('Circular module sequence');
        (new DependencySorter)->sort(['A_A' => $a, 'B_B' => $b]);
    }

    public function test_cached_manifests_are_used_until_the_sources_change(): void
    {
        $modules = dirname(__DIR__, 2).'/Fixtures/modules';
        $file = sys_get_temp_dir().'/cosmos-manifests-'.uniqid().'.php';

        try {
            $this->assertSame(3, $this->registry()->writeCache($file));
            file_put_contents($file, str_replace("'1.0.0'", "'9.9.9'", (string) file_get_contents($file)));

            $cached = new ModuleRegistry($modules, new ModuleState($this->stateFile), cacheFile: $file);
            $this->assertSame(['Acme_Base', 'Acme_Shop', 'Acme_Blog'], array_keys($cached->enabled()));
            $this->assertSame('9.9.9', $cached->get('Acme_Shop')->version);

            $moved = new ModuleRegistry([$modules, '/nonexistent'], new ModuleState($this->stateFile), cacheFile: $file);
            $this->assertSame('1.0.0', $moved->get('Acme_Shop')->version);
        } finally {
            @unlink($file);
        }
    }
}
