<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Cosmos\Framework\Frontend\ComponentLocator;
use Cosmos\Framework\Frontend\NpmDependencies;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;

final class FrontendManifestCommand extends Command
{
    protected $signature = 'cosmos:frontend:manifest';

    protected $description = 'Print the React components of enabled modules and themes as JSON';

    public function handle(ComponentLocator $components, NpmDependencies $npm): int
    {
        $this->output->writeln((string) json_encode(
            ['core' => dirname(__DIR__, 3).'/resources/js/cosmos', 'npm' => array_keys($npm->declared()), ...$components->all()],
            JSON_UNESCAPED_SLASHES,
        ), OutputInterface::OUTPUT_RAW);

        return self::SUCCESS;
    }
}
