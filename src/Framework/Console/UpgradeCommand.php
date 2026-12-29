<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Composer\InstalledVersions;
use Cosmos\Framework\Frontend\NpmDependencies;
use Illuminate\Console\Command;

final class UpgradeCommand extends Command
{
    protected $signature = 'cosmos:upgrade';

    protected $description = 'Run migrations and refresh caches and static files after a code update';

    public function handle(): int
    {
        foreach (['config:clear', 'route:clear', 'view:clear', 'event:clear', 'cosmos:module:clear'] as $command) {
            $this->callSilent($command);
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (! file_exists(public_path('storage'))) {
            $this->callSilent('storage:link');
        }

        $this->call('cosmos:cache:flush');
        $this->call('cosmos:cache:prune');

        if ($this->laravel->isProduction() || is_file(config('cosmos.static_path').'/deployed_version.txt')) {
            $this->call('cosmos:static:deploy');
        }

        $version = InstalledVersions::isInstalled('slpxxv/cosmos-framework')
            ? InstalledVersions::getPrettyVersion('slpxxv/cosmos-framework')
            : 'dev';
        if (config('cosmos.frontend.renderer') === 'react' && $this->laravel->make(NpmDependencies::class)->missing(base_path('package.json')) !== []) {
            $this->warn('Modules need npm packages: run php artisan cosmos:frontend:deps, then npm install && npm run build.');
        }

        $this->info("Cosmos {$version} is up to date.");

        if ($this->laravel->isProduction()) {
            $this->line('Run <comment>php artisan optimize</comment> to cache configuration and routes.');
        }

        return self::SUCCESS;
    }
}
