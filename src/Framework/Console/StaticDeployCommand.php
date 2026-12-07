<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\Theme\ThemeDefinition;
use Cosmos\Framework\View\Theme\ThemeRegistry;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

final class StaticDeployCommand extends Command
{
    protected $signature = 'cosmos:static:deploy {--area=* : Limit to areas (admin, frontend)}';

    protected $description = 'Deploy static view files (css, js, images) to public/static';

    public function handle(Filesystem $fs, ModuleRegistry $modules, ThemeRegistry $themes): int
    {
        $target = config('cosmos.static_path');
        $areas = $this->option('area') ?: array_map(fn (Area $a) => $a->value, Area::cases());

        foreach ($areas as $areaCode) {
            $area = Area::from($areaCode);
            $areaThemes = $themes->forArea($area) ?: [null];

            foreach ($areaThemes as $theme) {
                $dir = $target.'/'.$area->value.'/'.($theme?->code ?? '_/_');
                $fs->deleteDirectory($dir);
                $count = $this->deployTheme($fs, $modules, $themes, $area, $theme, $dir);
                $this->line(sprintf('  %s/%s <info>%d files</info>', $area->value, $theme?->code ?? '(no theme)', $count));
            }
        }

        $fs->put($target.'/deployed_version.txt', (string) time());
        $this->info('Static files deployed.');

        return self::SUCCESS;
    }

    private function deployTheme(Filesystem $fs, ModuleRegistry $modules, ThemeRegistry $themes, Area $area, ?ThemeDefinition $theme, string $dir): int
    {
        /** @var array<string, string> */
        $map = [];

        foreach ($modules->enabled() as $module) {
            foreach ([Area::BASE, $area->value] as $sub) {
                foreach ($this->files($fs, $module->path("view/{$sub}/web")) as $relative => $source) {
                    $map["{$module->name}/{$relative}"] = $source;
                }
            }
        }

        $chain = $theme === null ? [] : array_reverse($themes->chain($theme));
        foreach ($chain as $ancestor) {
            foreach ($this->files($fs, $ancestor->path('web')) as $relative => $source) {
                $map[$relative] = $source;
            }
            foreach ($modules->enabled() as $module) {
                foreach ($this->files($fs, $ancestor->path("{$module->name}/web")) as $relative => $source) {
                    $map["{$module->name}/{$relative}"] = $source;
                }
            }
        }

        foreach ($map as $relative => $source) {
            $fs->ensureDirectoryExists(dirname("{$dir}/{$relative}"));
            $fs->copy($source, "{$dir}/{$relative}");
        }

        return count($map);
    }

    /** @return array<string, string> */
    private function files(Filesystem $fs, string $root): array
    {
        if (! $fs->isDirectory($root)) {
            return [];
        }
        $files = [];
        foreach ($fs->allFiles($root) as $file) {
            $files[str_replace('\\', '/', $file->getRelativePathname())] = $file->getPathname();
        }

        return $files;
    }
}
