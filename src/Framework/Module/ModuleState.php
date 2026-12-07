<?php

declare(strict_types=1);

namespace Cosmos\Framework\Module;

final class ModuleState
{
    /** @var array<string, bool>|null */
    private ?array $state = null;

    public function __construct(private readonly string $file) {}

    public function isEnabled(string $module): bool
    {
        return $this->all()[$module] ?? true;
    }

    public function isKnown(string $module): bool
    {
        return array_key_exists($module, $this->all());
    }

    /** @return array<string, bool> */
    public function all(): array
    {
        if ($this->state === null) {
            $this->state = is_file($this->file) ? array_map('boolval', (array) require $this->file) : [];
        }

        return $this->state;
    }

    /** @param array<string, bool> $changes */
    public function write(array $changes): void
    {
        $state = array_merge($this->all(), $changes);
        ksort($state);

        $lines = array_map(
            fn (string $name, bool $on) => sprintf("    '%s' => %s,", $name, $on ? 'true' : 'false'),
            array_keys($state),
            $state,
        );

        $php = "<?php\n\n// Managed by `php artisan cosmos:module:enable|disable`.\nreturn [\n".implode("\n", $lines)."\n];\n";
        file_put_contents($this->file, $php);
        $this->state = $state;

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($this->file, true);
        }
    }
}
