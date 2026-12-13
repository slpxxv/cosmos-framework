<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Block;

use Cosmos\Framework\Module\ModuleDefinition;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;

final class ModuleList extends Template
{
    public function __construct(FileResolver $files, TemplateEngine $engine, private readonly ModuleRegistry $modules)
    {
        parent::__construct($files, $engine);
    }

    /** @return array<string, ModuleDefinition> */
    public function getModules(): array
    {
        return $this->modules->all();
    }

    public function position(string $name): ?int
    {
        $index = array_search($name, array_keys($this->modules->enabled()), true);

        return $index === false ? null : $index + 1;
    }

    public function relativePath(ModuleDefinition $module): string
    {
        return str_replace(base_path().'/', '', $module->path);
    }
}
