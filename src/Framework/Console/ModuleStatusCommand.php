<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Cosmos\Framework\Module\ModuleRegistry;
use Illuminate\Console\Command;

final class ModuleStatusCommand extends Command
{
    protected $signature = 'cosmos:module:status';

    protected $description = 'List modules with their state and load order';

    public function handle(ModuleRegistry $registry): int
    {
        $rows = [];
        $order = array_flip(array_keys($registry->enabled()));

        foreach ($registry->all() as $module) {
            $enabled = $registry->isEnabled($module->name);
            $rows[] = [
                $enabled ? $order[$module->name] + 1 : '–',
                $module->name,
                $module->version,
                $enabled ? '<info>enabled</info>' : '<comment>disabled</comment>',
                implode(', ', $module->sequence) ?: '–',
            ];
        }

        $this->table(['#', 'Module', 'Version', 'State', 'Depends on'], $rows);

        return self::SUCCESS;
    }
}
