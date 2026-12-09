<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Cosmos\Framework\Frontend\NpmDependencies;
use Illuminate\Console\Command;

final class FrontendDependenciesCommand extends Command
{
    protected $signature = 'cosmos:frontend:deps {--check : Only report; fail when something is missing}';

    protected $description = 'Add the npm packages modules need to package.json';

    public function handle(NpmDependencies $npm): int
    {
        $file = base_path('package.json');
        $missing = $npm->missing($file);
        if ($missing === []) {
            $this->info('package.json has everything the modules need.');

            return self::SUCCESS;
        }
        foreach ($missing as $name => $version) {
            $this->line("  + {$name} {$version}");
        }
        if ($this->option('check')) {
            return self::FAILURE;
        }
        $npm->write($file);
        $this->info('Added to package.json. Now run: npm install && npm run build');

        return self::SUCCESS;
    }
}
