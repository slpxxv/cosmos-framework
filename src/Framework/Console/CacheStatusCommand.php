<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Cosmos\Framework\Cache\CacheManager;
use Illuminate\Console\Command;

final class CacheStatusCommand extends Command
{
    protected $signature = 'cosmos:cache:status';

    protected $description = 'Show Cosmos cache types and their state';

    public function handle(CacheManager $cache): int
    {
        $rows = [];
        foreach ($cache->types() as $type) {
            $rows[] = [
                $type->code,
                $type->label,
                $cache->isEnabled($type->code) ? '<info>enabled</info>' : '<comment>disabled</comment>',
                $cache->isInvalidated($type->code) ? '<error>invalidated</error>' : '',
            ];
        }
        $this->table(['Code', 'Type', 'State', ''], $rows);

        return self::SUCCESS;
    }
}
