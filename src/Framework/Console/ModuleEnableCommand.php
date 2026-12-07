<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Module\ModuleRegistry;
use Illuminate\Console\Command;

final class ModuleEnableCommand extends Command
{
    protected $signature = 'cosmos:module:enable {modules* : Module names, e.g. Cosmos_Config}';

    protected $description = 'Enable one or more modules';

    public function handle(ModuleRegistry $registry, CacheManager $cache): int
    {
        $names = $this->argument('modules');
        $changes = [];

        foreach ($names as $name) {
            if (! $registry->has($name)) {
                $this->error("Unknown module {$name}.");

                return self::FAILURE;
            }
            foreach ($registry->get($name)->sequence as $dependency) {
                if (! $registry->isEnabled($dependency) && ! in_array($dependency, $names, true)) {
                    $this->error("{$name} requires {$dependency}; enable it as well.");

                    return self::FAILURE;
                }
            }
            $changes[$name] = true;
        }

        $registry->state()->write($changes);
        $cache->flush();
        $this->info('Enabled: '.implode(', ', $names).'. Cosmos caches flushed.');
        $this->line('Run <comment>php artisan migrate</comment> to apply module schema changes.');

        return self::SUCCESS;
    }
}
