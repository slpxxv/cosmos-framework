<?php

declare(strict_types=1);

namespace Cosmos\Framework\Frontend;

use Cosmos\Framework\Module\ModuleException;
use Cosmos\Framework\Module\ModuleRegistry;

final readonly class NpmDependencies
{
    private const string NAME = '#^(@[a-z0-9~][a-z0-9._~-]*/)?[a-z0-9~][a-z0-9._~-]*$#';

    private const string VERSION = '#^[\^~<>=v ]*\d[0-9a-zA-Z.\-+ |<>=^~*]*$#';

    public function __construct(private ModuleRegistry $modules) {}

    /** @return array<string, string> */
    public function declared(): array
    {
        $packages = [];
        foreach ($this->modules->enabled() as $module) {
            foreach ($module->npm as $name => $version) {
                if (preg_match(self::NAME, (string) $name) !== 1 || ! is_string($version) || preg_match(self::VERSION, $version) !== 1) {
                    throw new ModuleException(sprintf('%s/module.json: invalid npm entry "%s".', $module->path, $name));
                }
                $packages[$name] ??= $version;
            }
        }
        ksort($packages);

        return $packages;
    }

    /** @return array<string, string> */
    public function missing(string $packageJson): array
    {
        if (! is_file($packageJson)) {
            return [];
        }
        $json = json_decode((string) file_get_contents($packageJson), true) ?: [];

        return array_diff_key($this->declared(), $json['dependencies'] ?? [], $json['devDependencies'] ?? []);
    }

    public function write(string $packageJson): void
    {
        $missing = $this->missing($packageJson);
        if ($missing === []) {
            return;
        }
        $json = json_decode((string) file_get_contents($packageJson), false, 512, JSON_THROW_ON_ERROR);
        $dependencies = [...(array) ($json->dependencies ?? []), ...$missing];
        ksort($dependencies);
        $json->dependencies = (object) $dependencies;

        file_put_contents($packageJson, json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    }
}
