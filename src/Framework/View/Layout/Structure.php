<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Layout;

final class Structure
{
    public const string CONTAINER = 'container';

    public const string BLOCK = 'block';

    /** @var array<string, array{type: string, parent: ?string, alias: string, before: ?string, after: ?string, attributes: array<string, mixed>}> */
    private array $elements = [];

    /** @var array<string, list<string>> */
    private array $children = [];

    public function has(string $name): bool
    {
        return isset($this->elements[$name]);
    }

    /** @param array<string, mixed> $attributes */
    public function declare(string $name, string $type, ?string $parent, array $attributes = []): void
    {
        $existing = $this->elements[$name] ?? null;
        $alias = $attributes['as'] ?? $existing['alias'] ?? $name;
        unset($attributes['as']);

        $this->elements[$name] = [
            'type' => $type,
            'parent' => $existing['parent'] ?? null,
            'alias' => $alias,
            'before' => $attributes['before'] ?? $existing['before'] ?? null,
            'after' => $attributes['after'] ?? $existing['after'] ?? null,
            'attributes' => array_merge($existing['attributes'] ?? [], array_diff_key($attributes, ['before' => 1, 'after' => 1])),
        ];

        if ($parent !== null && ($existing === null || $existing['parent'] !== $parent)) {
            $this->attach($name, $parent);
        }
    }

    /** @param array<string, mixed> $attributes */
    public function update(string $name, array $attributes): void
    {
        if (! isset($this->elements[$name])) {
            return;
        }
        foreach (['before', 'after'] as $hint) {
            if (array_key_exists($hint, $attributes)) {
                $this->elements[$name][$hint] = $attributes[$hint];
                unset($attributes[$hint]);
            }
        }
        $this->elements[$name]['attributes'] = array_replace_recursive($this->elements[$name]['attributes'], $attributes);
    }

    public function type(string $name): ?string
    {
        return $this->elements[$name]['type'] ?? null;
    }

    public function parent(string $name): ?string
    {
        return $this->elements[$name]['parent'] ?? null;
    }

    public function alias(string $name): string
    {
        return $this->elements[$name]['alias'] ?? $name;
    }

    /** @return array<string, mixed> */
    public function attributes(string $name): array
    {
        return $this->elements[$name]['attributes'] ?? [];
    }

    public function attribute(string $name, string $key, mixed $default = null): mixed
    {
        return $this->elements[$name]['attributes'][$key] ?? $default;
    }

    public function move(string $name, string $destination, ?string $alias = null, ?string $before = null, ?string $after = null): void
    {
        if (! isset($this->elements[$name])) {
            return;
        }
        $this->detach($name);
        $this->elements[$name]['before'] = $before;
        $this->elements[$name]['after'] = $after;
        if ($alias !== null) {
            $this->elements[$name]['alias'] = $alias;
        }
        $this->attach($name, $destination);
    }

    public function remove(string $name): void
    {
        foreach ($this->children[$name] ?? [] as $child) {
            $this->remove($child);
        }
        $this->detach($name);
        unset($this->elements[$name], $this->children[$name]);
    }

    /** @return list<string> */
    public function children(string $parent): array
    {
        $names = array_values(array_filter(
            $this->children[$parent] ?? [],
            fn (string $child) => isset($this->elements[$child]),
        ));

        $ordered = $names;
        foreach ($names as $name) {
            $before = $this->elements[$name]['before'];
            $after = $this->elements[$name]['after'];
            if ($before === null && $after === null) {
                continue;
            }

            $ordered = array_values(array_diff($ordered, [$name]));
            $sibling = $before ?? $after;

            if ($sibling === '-') {
                if ($before !== null) {
                    array_unshift($ordered, $name);
                } else {
                    $ordered[] = $name;
                }

                continue;
            }

            $index = array_search($sibling, $ordered, true);
            if ($index === false) {
                $ordered[] = $name;

                continue;
            }
            array_splice($ordered, $before !== null ? $index : $index + 1, 0, [$name]);
        }

        return $ordered;
    }

    public function childByAlias(string $parent, string $alias): ?string
    {
        foreach ($this->children($parent) as $child) {
            if ($this->elements[$child]['alias'] === $alias) {
                return $child;
            }
        }

        return null;
    }

    private function attach(string $name, string $parent): void
    {
        $this->detach($name);
        $this->elements[$name]['parent'] = $parent;
        $this->children[$parent][] = $name;
    }

    private function detach(string $name): void
    {
        $parent = $this->elements[$name]['parent'] ?? null;
        if ($parent !== null) {
            $this->children[$parent] = array_values(array_diff($this->children[$parent] ?? [], [$name]));
        }
    }
}
