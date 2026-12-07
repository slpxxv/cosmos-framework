<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Cosmos\Framework\Cache\CacheManager;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class CacheFlushCommand extends Command
{
    protected $signature = 'cosmos:cache:flush {types?* : Cache type codes; all types when omitted}';

    protected $description = 'Flush Cosmos cache types';

    public function handle(CacheManager $cache): int
    {
        $types = $this->argument('types');
        try {
            $cache->flush(...$types);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info('Flushed: '.implode(', ', $types ?: array_keys($cache->types())));

        return self::SUCCESS;
    }
}
