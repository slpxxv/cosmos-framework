<?php

declare(strict_types=1);

namespace Cosmos\Framework\Module;

final class ModuleRegistry
{
    /** @var array<string, ModuleDefinition>|null */
    private ?array $all = null;

    /** @var array<string, ModuleDefinition>|null */
    private ?array $enabled = null;

    /**
     * @param  string|list<string>  $modulesPaths
     * @param  list<string>  $packagePaths
     */
    public function __construct(
        private readonly string|array $modulesPaths,
        private readonly ModuleState $state,
        private readonly DependencySorter $sorter = new DependencySorter,
        private readonly array $packagePaths = [],
    ) {}

    /** @return array<string, ModuleDefinition> */
    public function all(): array
    {
        if ($this->all === null) {
            $found = [];
            foreach ((array) $this->modulesPaths as $directory) {
                foreach (glob($directory.'/*/*/module.json') ?: [] as $manifest) {
                    $this->add($found, ModuleDefinition::fromManifest($manifest));
                }
            }
            foreach ($this->packagePaths as $path) {
                $this->add($found, ModuleDefinition::fromPackage($path.'/module.json'));
            }
            $this->all = $this->sorter->sort($found, strict: false);
        }

        return $this->all;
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
        $result = [];
        foreach ($this->enabled() as $module) {
            $path = $module->etcFile($file);
            if (is_file($path)) {
                $result[$module->name] = (array) require $path;
            }
        }

        return $result;
    }

    public function state(): ModuleState
    {
        return $this->state;
    }

    public function reset(): void
    {
        $this->all = $this->enabled = null;
    }
}
