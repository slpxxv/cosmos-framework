<?php

declare(strict_types=1);

namespace Cosmos\Framework\Translation;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\Traits\ForwardsCalls;
use Throwable;

/**
 * Puts the texts of the framework below the files of modules and of the application,
 * and the overrides above all of them.
 */
final readonly class TranslationLoader implements Loader
{
    use ForwardsCalls;

    /** Groups of Laravel that the framework translates. */
    public const array GROUPS = ['auth', 'pagination', 'passwords', 'validation'];

    public const string PATH = __DIR__.'/../i18n';

    public function __construct(
        private Loader $files,
        private Container $container,
    ) {}

    public function load($locale, $group, $namespace = null): array
    {
        if ($group === '*' && $namespace === '*') {
            return array_replace($this->fileLines((string) $locale), $this->overrides((string) $locale));
        }

        $lines = $this->files->load($locale, $group, $namespace);
        if (($namespace === null || $namespace === '*') && in_array($group, self::GROUPS, true) && $this->isLocale((string) $locale)) {
            $own = self::PATH."/{$locale}/{$group}.php";
            if (is_file($own)) {
                return array_replace_recursive((array) require $own, $lines);
            }
        }

        return $lines;
    }

    /**
     * The phrases of the translation files, without the overrides.
     *
     * @return array<string, string>
     */
    public function fileLines(string $locale): array
    {
        $own = [];
        $file = self::PATH."/{$locale}.json";
        if ($this->isLocale($locale) && is_file($file)) {
            $own = (array) json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        }

        return array_replace($own, $this->files->load($locale, '*', '*'));
    }

    public function addNamespace($namespace, $hint): void
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path): void
    {
        $this->files->addJsonPath($path);
    }

    /** @return array<string, string> */
    public function namespaces(): array
    {
        return $this->files->namespaces();
    }

    /** @param array<array-key, mixed> $parameters */
    public function __call(string $method, array $parameters): mixed
    {
        return $this->forwardCallTo($this->files, $method, $parameters);
    }

    /** @return array<string, string> */
    private function overrides(string $locale): array
    {
        try {
            return $this->container->make(TranslationOverrides::class)->forLocale($locale);
        } catch (Throwable) {
            return [];
        }
    }

    private function isLocale(string $locale): bool
    {
        return preg_match('/^[A-Za-z]{2,3}([_-][A-Za-z0-9]{2,8})?$/', $locale) === 1;
    }
}
