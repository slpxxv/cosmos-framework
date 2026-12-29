<?php

declare(strict_types=1);

namespace Cosmos\Framework\Module;

final class ModuleRegistry
{
    /** @var array<string, ModuleDefinition>|null */
    private ?array $all = null;

    /** @var array<string, ModuleDefinition>|null */
    private ?array $enabled = null;

    /** @var array<string, array<string, string>> paths of an etc file by module name, per file */
    private array $declarations = [];

    /**
     * @param  string|list<string>  $modulesPaths
     * @param  list<string>  $packagePaths
     */
    public function __construct(
        private readonly string|array $modulesPaths,
        private readonly ModuleState $state,
        private readonly DependencySorter $sorter = new DependencySorter,
        private readonly array $packagePaths = [],
        private readonly ?string $cacheFile = null,
    ) {}

    /** @return array<string, ModuleDefinition> */
    public function all(): array
    {
        return $this->all ??= $this->cached() ?? $this->scan();
    }

    /** Stores the manifests so that they are not searched for and read on every request. */
    public function writeCache(string $file): int
    {
        $modules = $this->scan();
        $export = var_export([
            'sources' => $this->sources(),
            'modules' => array_map(get_object_vars(...), $modules),
        ], true);
        file_put_contents($file, "<?php\n\nreturn {$export};\n", LOCK_EX);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }

        return count($modules);
    }

    /** @return array<string, ModuleDefinition> */
    private function scan(): array
    {
        $found = [];
        foreach ((array) $this->modulesPaths as $directory) {
            foreach (glob($directory.'/*/*/module.json') ?: [] as $manifest) {
                $this->add($found, ModuleDefinition::fromManifest($manifest));
            }
        }
        foreach ($this->packagePaths as $path) {
            $this->add($found, ModuleDefinition::fromPackage($path.'/module.json'));
        }

        return $this->sorter->sort($found, strict: false);
    }

    /** @return array<string, ModuleDefinition>|null null without a cache made for the same directories and packages */
    private function cached(): ?array
    {
        if ($this->cacheFile === null || ! is_file($this->cacheFile)) {
            return null;
        }
        $cache = (array) require $this->cacheFile;
        if (($cache['sources'] ?? null) !== $this->sources()) {
            return null;
        }

        return array_map(fn (array $module) => new ModuleDefinition(...$module), $cache['modules']);
    }

    /** @return list<list<string>> */
    private function sources(): array
    {
        return [array_values((array) $this->modulesPaths), $this->packagePaths];
    }

    /** @param array<string, ModuleDefinition> $found */
    private function add(array &$found, ModuleDefinition $definition): void
    {
        if (isset($found[$definition->name])) {
            throw new ModuleException(sprintf(
                'Module "%s" exists twice: %s and %s.', $definition->name, $found[$definition->name]->path, $definition->path
            ));
        }

        $found[$definition->name] = $definition;
    }

    /** @return array<string, ModuleDefinition> */
    public function enabled(): array
    {
        if ($this->enabled === null) {
            $enabled = array_filter($this->all(), fn (ModuleDefinition $m) => $this->state->isEnabled($m->name));
            $this->enabled = $this->sorter->sort($enabled);
        }

        return $this->enabled;
    }

    public function has(string $name): bool
    {
        return isset($this->all()[$name]);
    }

    public function isEnabled(string $name): bool
    {
        return isset($this->enabled()[$name]);
    }

    public function get(string $name): ModuleDefinition
    {
        return $this->all()[$name] ?? throw new ModuleException(sprintf('Unknown module "%s".', $name));
    }

    /** @return list<string> */
    public function dependentsOf(string $name): array
    {
        $dependents = [];
        foreach ($this->all() as $module) {
            if (in_array($name, $module->sequence, true)) {
                $dependents[] = $module->name;
            }
        }

        return $dependents;
    }

    /** @return array<string, array> */
    public function collect(string $file): array
    {
        if (! isset($this->declarations[$file])) {
            $this->declarations[$file] = [];
            foreach ($this->enabled() as $module) {
                $path = $module->etcFile($file);
                if (is_file($path)) {
                    $this->declarations[$file][$module->name] = $path;
                }
            }
        }

        return array_map(fn (string $path) => (array) require $path, $this->declarations[$file]);
    }

    public function state(): ModuleState
    {
        return $this->state;
    }

    public function reset(): void
    {
        $this->all = $this->enabled = null;
        $this->declarations = [];
    }
}
