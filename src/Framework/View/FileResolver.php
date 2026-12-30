<?php

declare(strict_types=1);

namespace Cosmos\Framework\View;

use Cosmos\Framework\Module\ModuleDefinition;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\View\Exception\FileNotFound;
use Cosmos\Framework\View\Exception\ViewException;

final class FileResolver
{
    public const string TEMPLATE_EXTENSION = '.blade.php';

    /** @var array<string, string> */
    private array $resolved = [];

    public function __construct(
        private readonly ModuleRegistry $modules,
        private readonly DesignContext $design,
    ) {}

    public function template(string $id): string
    {
        $file = str_ends_with($id, self::TEMPLATE_EXTENSION) ? $id : $id.self::TEMPLATE_EXTENSION;

        return $this->resolve('templates', $file, 'Template');
    }

    public function findTemplate(string $id): ?string
    {
        return $this->firstExisting($this->candidates('templates', $id.self::TEMPLATE_EXTENSION));
    }

    public function staticFile(string $id): string
    {
        return $this->resolve('web', $id, 'Static file');
    }

    public function findStaticFile(string $id): ?string
    {
        return $this->firstExisting($this->candidates('web', $id));
    }

    /** @return list<string> */
    public function layoutFiles(string $handle, string $type = 'layout'): array
    {
        $area = $this->design->area()->value;
        $files = [];

        foreach ($this->modules->enabled() as $module) {
            foreach ([Area::BASE, $area] as $dir) {
                $files[] = $module->path("view/{$dir}/{$type}/{$handle}.json");
            }
        }

        foreach (array_reverse($this->design->themeChain()) as $theme) {
            $files[] = $theme->path("{$type}/{$handle}.json");
            foreach ($this->modules->enabled() as $module) {
                $files[] = $theme->path("{$module->name}/{$type}/{$handle}.json");
            }
        }

        return array_values(array_filter($files, is_file(...)));
    }

    /** @return list<string> */
    public function candidates(string $type, string $id): array
    {
        [$module, $file] = $this->split($id);
        $area = $this->design->area()->value;
        $paths = [];

        foreach ($this->design->themeChain() as $theme) {
            $paths[] = $module === null
                ? $theme->path("{$type}/{$file}")
                : $theme->path("{$module->name}/{$type}/{$file}");
        }

        if ($module !== null) {
            $paths[] = $module->path("view/{$area}/{$type}/{$file}");
            $paths[] = $module->path('view/'.Area::BASE."/{$type}/{$file}");
        }

        return $paths;
    }

    private function resolve(string $type, string $id, string $kind): string
    {
        $key = $this->design->area()->value.'|'.($this->design->theme()?->code).'|'.$type.'|'.$id;
        if (isset($this->resolved[$key])) {
            return $this->resolved[$key];
        }

        $candidates = $this->candidates($type, $id);

        return $this->resolved[$key] = $this->firstExisting($candidates)
            ?? throw FileNotFound::for($kind, $id, $candidates);
    }

    /** @param list<string> $paths */
    private function firstExisting(array $paths): ?string
    {
        foreach ($paths as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /** @return array{0: ?ModuleDefinition, 1: string} */
    private function split(string $id): array
    {
        if (str_contains($id, '..')) {
            throw new ViewException(sprintf('Invalid view file id "%s".', $id));
        }

        if (! str_contains($id, '::')) {
            return [null, ltrim($id, '/')];
        }

        [$moduleName, $file] = explode('::', $id, 2);
        if (! $this->modules->isEnabled($moduleName)) {
            throw new ViewException(sprintf('View file "%s" refers to unknown or disabled module.', $id));
        }

        return [$this->modules->get($moduleName), ltrim($file, '/')];
    }
}
