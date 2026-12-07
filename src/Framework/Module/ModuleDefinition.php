<?php

declare(strict_types=1);

namespace Cosmos\Framework\Module;

final readonly class ModuleDefinition
{
    /**
     * @param  list<string>  $sequence
     * @param  list<string>  $providers
     */
    public function __construct(
        public string $name,
        public string $vendor,
        public string $module,
        public string $namespace,
        public string $path,
        public string $version,
        public string $description,
        public array $sequence = [],
        public array $providers = [],
        /** @var array<string, string> */
        public array $npm = [],
    ) {}

    public static function fromManifest(string $manifestFile): self
    {
        $path = dirname($manifestFile);
        $expected = basename(dirname($path)).'_'.basename($path);
        $raw = self::read($manifestFile);
        $name = $raw['name'] ?? $expected;

        if ($name !== $expected) {
            throw new ModuleException(sprintf(
                'Module "%s" is declared in %s; expected directory name %s.', $name, $path, str_replace('_', '/', $name)
            ));
        }

        return self::make($name, $path, $raw);
    }

    public static function fromPackage(string $manifestFile): self
    {
        $raw = self::read($manifestFile);
        $name = (string) ($raw['name'] ?? '');

        if (! preg_match('/^[A-Z][A-Za-z0-9]*_[A-Z][A-Za-z0-9]*$/', $name)) {
            throw new ModuleException(sprintf('%s needs a "name" like Vendor_Module.', $manifestFile));
        }

        return self::make($name, dirname($manifestFile), $raw);
    }

    /** @return array<string, mixed> */
    private static function read(string $manifestFile): array
    {
        return json_decode((string) file_get_contents($manifestFile), true, 512, JSON_THROW_ON_ERROR);
    }

    /** @param array<string, mixed> $raw */
    private static function make(string $name, string $path, array $raw): self
    {
        [$vendor, $module] = explode('_', $name, 2);

        return new self(
            name: $name,
            vendor: $vendor,
            module: $module,
            namespace: trim($raw['namespace'] ?? $vendor.'\\'.$module, '\\'),
            path: $path,
            version: (string) ($raw['version'] ?? '1.0.0'),
            description: (string) ($raw['description'] ?? ''),
            sequence: array_values($raw['sequence'] ?? []),
            providers: array_values($raw['providers'] ?? []),
            npm: (array) ($raw['npm'] ?? []),
        );
    }

    public function path(string $relative = ''): string
    {
        return $relative === '' ? $this->path : $this->path.DIRECTORY_SEPARATOR.ltrim($relative, '/');
    }

    public function etcFile(string $file): string
    {
        return $this->path('etc/'.$file);
    }
}
