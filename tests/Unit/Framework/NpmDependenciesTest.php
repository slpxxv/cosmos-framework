<?php

declare(strict_types=1);

namespace Tests\Unit\Framework;

use Cosmos\Framework\Frontend\NpmDependencies;
use Cosmos\Framework\Module\ModuleException;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleState;
use PHPUnit\Framework\TestCase;

final class NpmDependenciesTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/cosmos-npm-'.bin2hex(random_bytes(4));
        mkdir($this->dir.'/Acme/Chart', 0755, true);
        file_put_contents($this->dir.'/package.json', '{"dependencies": {"react": "^19.0"}, "scripts": {}}');
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), [$this->dir.'/package.json', $this->dir.'/Acme/Chart/module.json']);
        array_map(rmdir(...), [$this->dir.'/Acme/Chart', $this->dir.'/Acme', $this->dir]);
    }

    public function test_missing_packages_are_added_and_listed_versions_kept(): void
    {
        $npm = $this->npm(['dayjs' => '^1.11', 'react' => '^18']);
        $this->assertSame(['dayjs' => '^1.11'], $npm->missing($this->dir.'/package.json'));

        $npm->write($this->dir.'/package.json');

        $json = file_get_contents($this->dir.'/package.json');
        $this->assertSame(['dayjs' => '^1.11', 'react' => '^19.0'], json_decode($json, true)['dependencies']);
        $this->assertStringContainsString('"scripts": {}', $json);
    }

    public function test_only_registry_versions_are_accepted(): void
    {
        $this->expectException(ModuleException::class);
        $this->npm(['left-pad' => 'https://example.com/x.tgz'])->declared();
    }

    /** @param array<string, string> $packages */
    private function npm(array $packages): NpmDependencies
    {
        file_put_contents($this->dir.'/Acme/Chart/module.json', json_encode(['name' => 'Acme_Chart', 'npm' => $packages]));

        return new NpmDependencies(new ModuleRegistry($this->dir, new ModuleState('/nonexistent')));
    }
}
