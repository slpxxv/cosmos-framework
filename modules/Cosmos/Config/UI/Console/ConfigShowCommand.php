<?php

declare(strict_types=1);

namespace Cosmos\Config\UI\Console;

use Cosmos\Config\Application\Service\ConfigReader;
use Cosmos\Config\Application\Service\StructureBuilder;
use Illuminate\Console\Command;

final class ConfigShowCommand extends Command
{
    protected $signature = 'cosmos:config:show {prefix? : Only paths starting with this, e.g. general/} {--scope=default} {--scope-id=0}';

    protected $description = 'Show effective system settings';

    public function handle(ConfigReader $reader, StructureBuilder $structure): int
    {
        $paths = array_keys($reader->defaults());
        foreach ($structure->get()->sections() as $section) {
            foreach ($section->fields() as $field) {
                $paths[] = $field->path->value;
            }
        }
        $paths = array_unique($paths);
        sort($paths);

        $prefix = (string) $this->argument('prefix');
        $rows = [];
        foreach ($paths as $path) {
            if ($prefix !== '' && ! str_starts_with($path, $prefix)) {
                continue;
            }
            $field = $structure->get()->field($path);
            $value = $reader->getValue($path, (string) $this->option('scope'), (string) $this->option('scope-id'));
            $rows[] = [$path, $field?->sensitive && $value !== null ? '******' : $this->format($value)];
        }

        $this->table(['Path', 'Value'], $rows);

        return self::SUCCESS;
    }

    private function format(mixed $value): string
    {
        return match (true) {
            $value === null => '<comment>null</comment>',
            is_bool($value) => $value ? 'true' : 'false',
            is_array($value) => implode(', ', $value),
            default => (string) $value,
        };
    }
}
