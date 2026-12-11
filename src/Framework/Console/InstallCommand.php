<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class InstallCommand extends Command
{
    protected $signature = 'cosmos:install
        {--admin-email= : E-mail of the first administrator}
        {--admin-password= : Password (asked for when omitted)}
        {--admin-name= : Display name}';

    protected $description = 'Install Cosmos into this project';

    public function handle(): int
    {
        if (! config('app.key')) {
            $this->error('APP_KEY is missing. Copy .env.example to .env and run php artisan key:generate.');

            return self::FAILURE;
        }

        $connection = config('database.default');
        if (config("database.connections.{$connection}.driver") === 'sqlite') {
            $file = (string) config("database.connections.{$connection}.database");
            if ($file !== ':memory:' && ! is_file($file)) {
                touch($file);
            }
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (! file_exists(public_path('storage'))) {
            $this->callSilent('storage:link');
        }

        if ($this->createAdmin() !== self::SUCCESS) {
            return self::FAILURE;
        }

        if ($this->laravel->isProduction()) {
            $this->call('cosmos:static:deploy');
        }

        $this->info('Cosmos is installed. Admin area: /'.config('cosmos.admin_path'));

        return self::SUCCESS;
    }

    private function canAsk(): bool
    {
        return $this->input->isInteractive() && (app()->runningUnitTests() || stream_isatty(STDIN));
    }

    private function createAdmin(): int
    {
        if (! Schema::hasTable('admin_users') || DB::table('admin_users')->exists()) {
            return self::SUCCESS;
        }

        $email = $this->option('admin-email') ?: ($this->canAsk() ? $this->ask('Administrator e-mail') : null);
        if (! $email) {
            $this->warn('No administrator yet. Create one with php artisan cosmos:admin:create <email>.');

            return self::SUCCESS;
        }

        return $this->call('cosmos:admin:create', array_filter([
            'email' => $email,
            '--password' => $this->option('admin-password'),
            '--name' => $this->option('admin-name'),
        ]));
    }
}
