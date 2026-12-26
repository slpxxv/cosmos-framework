<?php

declare(strict_types=1);

namespace Cosmos\Config\UI\Console;

use Cosmos\Config\Application\Service\SaveSettings;
use Cosmos\Config\Application\Service\StructureBuilder;
use Cosmos\Config\Domain\Model\ConfigPath;
use Cosmos\Config\Domain\Model\Scope;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class ConfigSetCommand extends Command
{
    protected $signature = 'cosmos:config:set
        {path : section/group/field}
        {value? : New value (comma-separated for multiselect)}
        {--unset : Remove the stored value so the default applies}
        {--scope=default} {--scope-id=0}';

    protected $description = 'Set a system setting';

    public function handle(SaveSettings $save, StructureBuilder $structure): int
    {
        try {
            $path = new ConfigPath((string) $this->argument('path'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $field = $structure->get()->field($path->value);
        if ($field === null) {
            $this->error("Setting {$path} is not declared in any module's etc/settings.php.");

            return self::FAILURE;
        }

        $key = $path->group.'/'.$path->field;
        $value = $this->argument('value');
        if ($field->isMultiple() && is_string($value)) {
            $value = array_map(trim(...), explode(',', $value));
        }

        try {
            $changed = $save->handle(
                $path->section,
                $this->option('unset') ? [] : [$key => $value],
                $this->option('unset') ? [$key] : [],
                new Scope((string) $this->option('scope'), (string) $this->option('scope-id')),
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                $this->error(implode(' ', $messages));
            }

            return self::FAILURE;
        }

        $this->info($changed === [] ? 'Nothing changed.' : "Saved {$path}.");

        return self::SUCCESS;
    }
}
