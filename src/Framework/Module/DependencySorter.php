<?php

declare(strict_types=1);

namespace Cosmos\Framework\Module;

final class DependencySorter
{
    /**
     * @param  array<string, ModuleDefinition>  $modules
     * @return array<string, ModuleDefinition>
     */
    public function sort(array $modules, bool $strict = true): array
    {
        ksort($modules);
        $sorted = [];
        $state = [];

        $visit = function (string $name, array $trail) use (&$visit, &$sorted, &$state, $modules, $strict): void {
            if (($state[$name] ?? null) === 'done') {
                return;
            }
            if (($state[$name] ?? null) === 'visiting') {
                throw new ModuleException('Circular module sequence: '.implode(' -> ', [...$trail, $name]));
            }

            $state[$name] = 'visiting';
            foreach ($modules[$name]->sequence as $dependency) {
                if (! isset($modules[$dependency])) {
                    if (! $strict) {
                        continue;
                    }
                    throw new ModuleException(sprintf(
                        'Module "%s" depends on "%s", which is missing or disabled.', $name, $dependency
                    ));
                }
                $visit($dependency, [...$trail, $name]);
            }
            $state[$name] = 'done';
            $sorted[$name] = $modules[$name];
        };

        foreach (array_keys($modules) as $name) {
            $visit($name, []);
        }

        return $sorted;
    }
}
