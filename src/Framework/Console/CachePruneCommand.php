<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Cosmos\Framework\Cache\CachePruner;
use Illuminate\Console\Command;

final class CachePruneCommand extends Command
{
    protected $signature = 'cosmos:cache:prune';

    protected $description = 'Delete expired and flushed entries from a database or file cache store';

    public function handle(CachePruner $pruner): int
    {
        $deleted = $pruner->prune();
        $this->info($deleted === null ? 'The cache store removes expired entries itself.' : "Deleted entries: {$deleted}");

        return self::SUCCESS;
    }
}
