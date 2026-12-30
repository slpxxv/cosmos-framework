<?php

declare(strict_types=1);

namespace Cosmos\Backend\Application\Menu;

use Cosmos\Framework\Acl\Authorization;
use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Module\ModuleRegistry;

final class MenuBuilder
{
    /** @var array<string, MenuItem>|null */
    private ?array $tree = null;

    public function __construct(
        private readonly ModuleRegistry $modules,
        private readonly CacheManager $cache,
        private readonly Authorization $authorization,
    ) {}

    /** @return array<string, MenuItem> */
    public function tree(?string $activeId = null): array
    {
        // The menu and the breadcrumbs get builders of their own; the tree is the same for one request.
        $this->tree ??= request()->attributes->get(self::class);
        if ($this->tree === null) {
            $declared = $this->cache->remember('structure', 'admin_menu', function (): array {
                $merged = [];
                foreach ($this->modules->collect('menu.php') as $items) {
                    $merged = array_replace_recursive($merged, $items);
                }

                return $merged;
            });
            $this->tree = $this->build($this->expand($declared));
            request()->attributes->set(self::class, $this->tree);
        }

        if ($activeId !== null) {
            $this->markActive($this->tree, $activeId);
        }

        return $this->tree;
    }

    /**
     * Replaces every item that names a MenuProvider with the items of that provider. They take its place:
     * same parent and sort, and whatever was declared under it moves up beside them.
     *
     * @param  array<string, array<string, mixed>>  $declared
     * @return array<string, array<string, mixed>>
     */
    private function expand(array $declared): array
    {
        $expanded = $replaced = [];
        foreach ($declared as $id => $item) {
            if (! isset($item['provider'])) {
                $expanded[$id] = $item;

                continue;
            }
            $replaced[$id] = $item['parent'] ?? null;
            $acl = array_key_exists('acl', $item) ? $item['acl'] : $id;
            if (($item['disabled'] ?? false) === true || ($acl !== null && ! $this->authorization->isAllowed($acl))) {
                continue;
            }
            foreach (app($item['provider'])->items() as $key => $child) {
                $expanded["{$id}.{$key}"] = [...$child, 'parent' => $item['parent'] ?? null, 'sort' => $item['sort'] ?? 0];
            }
        }
        foreach ($expanded as &$item) {
            if (array_key_exists($item['parent'] ?? '', $replaced)) {
                $item['parent'] = $replaced[$item['parent']];
            }
        }

        return $expanded;
    }

    /**
     * @param  array<string, array<string, mixed>>  $declared
     * @return array<string, MenuItem>
     */
    private function build(array $declared): array
    {
        $items = [];
        foreach ($declared as $id => $item) {
            if (($item['disabled'] ?? false) === true) {
                continue;
            }
            $items[$id] = new MenuItem(
                id: $id,
                title: (string) __($item['title'] ?? $id),
                route: $item['route'] ?? null,
                routeParameters: $item['route_parameters'] ?? [],
                icon: $item['icon'] ?? null,
                sort: (int) ($item['sort'] ?? 0),
                acl: array_key_exists('acl', $item) ? $item['acl'] : $id,
                parent: $item['parent'] ?? null,
            );
        }

        $roots = [];
        foreach ($items as $id => $item) {
            if ($item->parent === null) {
                $roots[$id] = $item;
            } elseif (isset($items[$item->parent])) {
                $items[$item->parent]->children[$id] = $item;
            }
        }

        return $this->prune($roots);
    }

    /**
     * @param  array<string, MenuItem>  $items
     * @return array<string, MenuItem>
     */
    private function prune(array $items): array
    {
        foreach ($items as $id => $item) {
            if ($item->acl !== null && ! $this->authorization->isAllowed($item->acl)) {
                unset($items[$id]);

                continue;
            }
            $item->children = $this->prune($item->children);
            if ($item->route === null && $item->children === []) {
                unset($items[$id]);
            }
        }
        uasort($items, fn (MenuItem $a, MenuItem $b) => $a->sort <=> $b->sort);

        return $items;
    }

    /** @param array<string, MenuItem> $items */
    private function markActive(array $items, string $activeId): bool
    {
        foreach ($items as $item) {
            $item->active = $item->id === $activeId || $this->markActive($item->children, $activeId);
            if ($item->active) {
                return true;
            }
        }

        return false;
    }

    /** @return list<MenuItem> */
    public function trail(?string $activeId): array
    {
        if ($activeId === null) {
            return [];
        }

        $find = function (array $items, array $path) use (&$find, $activeId): ?array {
            foreach ($items as $item) {
                if ($item->id === $activeId) {
                    return [...$path, $item];
                }
                $found = $find($item->children, [...$path, $item]);
                if ($found !== null) {
                    return $found;
                }
            }

            return null;
        };

        return $find($this->tree(), []) ?? [];
    }
}
