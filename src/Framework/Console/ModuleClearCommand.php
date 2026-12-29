<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Cosmos\Framework\Module\ModuleServiceProvider;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

final class ModuleClearCommand extends Command
{
    protected $signature = 'cosmos:module:clear';

    protected $description = 'Remove the cached module manifests';

    public function handle(Filesystem $files): int
    {
        $files->delete($this->laravel->bootstrapPath(ModuleServiceProvider::CACHE_FILE));
        $this->info('Module manifest cache cleared.');

        return self::SUCCESS;
    }
}
