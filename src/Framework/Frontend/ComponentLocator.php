<?php

declare(strict_types=1);

namespace Cosmos\Framework\Frontend;

use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\DesignContext;
use Cosmos\Framework\View\Exception\FileNotFound;
use Cosmos\Framework\View\Theme\ThemeRegistry;

final class ComponentLocator
{
    private const array EXTENSIONS = ['tsx', 'jsx'];

    public function __construct(
        private readonly ModuleRegistry $modules,
        private readonly DesignContext $design,
        private readonly ThemeRegistry $themes,
    ) {}

    public function key(string $id): string
    {
        [$module, $name] = [...explode('::', $id, 2), ''];
        $candidates = [];

        foreach ($this->design->themeChain() as $theme) {
            foreach (self::EXTENSIONS as $extension) {
                $candidates[$candidates[] = $theme->path("{$module}/react/{$name}.{$extension}")] = "{$id}@{$theme->code}";
            }
        }
        if ($this->modules->isEnabled($module)) {
            foreach ([Area::Frontend->value, Area::BASE] as $area) {
                foreach (self::EXTENSIONS as $extension) {
                    $candidates[$candidates[] = $this->modules->get($module)->path("view/{$area}/react/{$name}.{$extension}")] = $id;
                }
            }
        }

        foreach ($candidates as $index => $path) {
            if (is_int($index) && is_file($path)) {
                return $candidates[$path];
            }
        }

        throw FileNotFound::for('React component', $id, array_values(array_filter($candidates, 'is_int', ARRAY_FILTER_USE_KEY)));
    }

    /** @return array{components: array<string, string>, extensions: list<string>} */
    public function all(): array
    {
        $components = [];
        $extensions = [];

        foreach ($this->modules->enabled() as $module) {
            foreach ([Area::BASE, Area::Frontend->value] as $area) {
                foreach ($this->scan($module->path("view/{$area}/react")) as $name => $file) {
                    if ($name === 'extensions') {
                        $extensions[] = $file;
                    } else {
                        $components["{$module->name}::{$name}"] = $file;
                    }
                }
            }
        }

        foreach ($this->themes->forArea(Area::Frontend) as $theme) {
            foreach ($this->modules->enabled() as $module) {
                foreach ($this->scan($theme->path("{$module->name}/react")) as $name => $file) {
                    $components["{$module->name}::{$name}@{$theme->code}"] = $file;
                }
            }
        }

        return ['components' => $components, 'extensions' => $extensions];
    }

    /** @return array<string, string> */
    private function scan(string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($directory) + 1));
            if (in_array($file->getExtension(), ['tsx', 'jsx', 'ts', 'js'], true)) {
                $name = substr($relative, 0, -strlen($file->getExtension()) - 1);
                if ($name === 'extensions' || in_array($file->getExtension(), self::EXTENSIONS, true)) {
                    $found[$name] = $file->getPathname();
                }
            }
        }
        ksort($found);

        return $found;
    }
}
