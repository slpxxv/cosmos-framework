<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Theme;

use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\Exception\ViewException;

final class ThemeRegistry
{
    /** @var array<string, array<string, ThemeDefinition>>|null */
    private ?array $themes = null;

    /** @param string|list<string> $themesPaths */
    public function __construct(private readonly string|array $themesPaths) {}

    /** @return array<string, ThemeDefinition> */
    public function forArea(Area $area): array
    {
        return $this->load()[$area->value] ?? [];
    }

    public function has(Area $area, string $code): bool
    {
        return isset($this->forArea($area)[$code]);
    }

    public function get(Area $area, string $code): ThemeDefinition
    {
        return $this->forArea($area)[$code]
            ?? throw new ViewException(sprintf('Theme "%s" not found for area "%s".', $code, $area->value));
    }

    /** @return list<ThemeDefinition> */
    public function chain(ThemeDefinition $theme): array
    {
        $chain = [];
        $seen = [];
        for ($current = $theme; $current !== null; $current = $current->parent ? $this->get($current->area, $current->parent) : null) {
            if (isset($seen[$current->code])) {
                throw new ViewException('Circular theme inheritance: '.implode(' -> ', [...array_keys($seen), $current->code]));
            }
            $seen[$current->code] = true;
            $chain[] = $current;
        }

        return $chain;
    }

    /** @return array<string, array<string, ThemeDefinition>> */
    private function load(): array
    {
        if ($this->themes !== null) {
            return $this->themes;
        }

        $this->themes = [];
        $manifests = [];
        foreach ((array) $this->themesPaths as $directory) {
            $manifests = [...$manifests, ...(glob($directory.'/*/*/*/theme.json') ?: [])];
        }

        foreach ($manifests as $manifest) {
            $path = dirname($manifest);
            $area = Area::tryFrom(basename(dirname($path, 2)));
            if ($area === null) {
                continue;
            }
            $raw = json_decode((string) file_get_contents($manifest), true, 512, JSON_THROW_ON_ERROR);
            $code = basename(dirname($path)).'/'.basename($path);
            $this->themes[$area->value][$code] = new ThemeDefinition(
                area: $area,
                code: $code,
                title: (string) ($raw['title'] ?? $code),
                path: $path,
                parent: $raw['parent'] ?? null,
            );
        }

        return $this->themes;
    }
}
