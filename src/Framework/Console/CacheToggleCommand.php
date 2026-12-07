<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Cosmos\Framework\Cache\CacheManager;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class CacheToggleCommand extends Command
{
    protected $signature = 'cosmos:cache:toggle {state : on|off} {types* : Cache type codes}';

    protected $description = 'Enable or disable Cosmos cache types';

    public function handle(CacheManager $cache): int
    {
        $state = $this->argument('state');
        if (! in_array($state, ['on', 'off'], true)) {
            $this->error('State must be "on" or "off".');

            return self::FAILURE;
        }

        try {
            foreach ($this->argument('types') as $type) {
                $cache->setEnabled($type, $state === 'on');
            }
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Done.');

        return self::SUCCESS;
    }
}
