<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleServiceProvider;
use Illuminate\Console\Command;

final class ModuleCacheCommand extends Command
{
    protected $signature = 'cosmos:module:cache';

    protected $description = 'Cache module manifests for web requests';

    public function handle(ModuleRegistry $registry): int
    {
        $count = $registry->writeCache($this->laravel->bootstrapPath(ModuleServiceProvider::CACHE_FILE));
        $this->info("Cached {$count} module manifests.");

        return self::SUCCESS;
    }
}
