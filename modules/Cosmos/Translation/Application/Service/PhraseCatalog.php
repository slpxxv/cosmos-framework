<?php

declare(strict_types=1);

namespace Cosmos\Translation\Application\Service;

use Cosmos\Config\Application\Source\Locales;
use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Translation\PhraseScanner;
use Cosmos\Framework\Translation\TranslationLoader;
use Cosmos\Translation\Domain\Repository\TranslationRepository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Arr;

/**
 * Every phrase that can be translated: written in the code of modules, themes and the
 * application, declared in etc/ files, listed in a translation file or saved before.
 */
final class PhraseCatalog
{
    /** @var list<string>|null */
    private ?array $phrases = null;

    public function __construct(
        private readonly ModuleRegistry $modules,
        private readonly PhraseScanner $scanner,
        private readonly CacheManager $cache,
        private readonly TranslationRepository $translations,
        private readonly Locales $locales,
        private readonly Application $app,
    ) {}

    /** @return list<Phrase> sorted by the source text */
    public function forLocale(string $locale): array
    {
        $loader = $this->loader();
        $files = $loader->fileLines($locale);
        $custom = $this->translations->all($locale);

        $phrases = [];
        foreach ([...$this->phrases(), ...array_keys($custom)] as $key) {
            $key = (string) $key;
            $phrases[$key] ??= new Phrase(
                $key,
                $key,
                $files[$key] ?? ($locale === 'en' ? $key : null),
                $custom[$key] ?? null,
                $locale !== 'en' && ! isset($files[$key]) && ! isset($custom[$key]),
            );
        }
        foreach (TranslationLoader::GROUPS as $group) {
            $source = $this->lines('en', $group);
            $translated = $locale === 'en' ? $source : $this->lines($locale, $group);
            foreach ($source as $key => $text) {
                $phrases[$key] = new Phrase(
                    $key,
                    $text,
                    $files[$key] ?? $translated[$key] ?? null,
                    $custom[$key] ?? null,
                    $locale !== 'en' && ! isset($files[$key]) && ! isset($translated[$key]) && ! isset($custom[$key]),
                );
            }
        }

        usort($phrases, fn (Phrase $a, Phrase $b) => [mb_strtolower($a->source), $a->key] <=> [mb_strtolower($b->source), $b->key]);

        return $phrases;
    }

    public function find(string $locale, string $id): ?Phrase
    {
        return Arr::first($this->forLocale($locale), fn (Phrase $phrase) => $phrase->id === $id);
    }

    /** @return list<string> the phrases of the code, the declarations and the files */
    public function phrases(): array
    {
        if ($this->phrases !== null) {
            return $this->phrases;
        }

        $phrases = [...$this->scanner->scan($this->directories()), ...$this->declared()];
        foreach (array_keys($this->locales->toOptions()) as $locale) {
            $phrases = [...$phrases, ...array_map(strval(...), array_keys($this->loader()->fileLines($locale)))];
        }

        return $this->phrases = array_values(array_unique(array_filter($phrases, fn (string $phrase) => $phrase !== '')));
    }

    /** @return list<string> */
    private function directories(): array
    {
        return [
            dirname(TranslationLoader::PATH),
            ...array_values(array_map(fn ($module) => $module->path, $this->modules->enabled())),
            (string) config('cosmos.themes_path'),
            dirname(__DIR__, 5).'/themes',
            $this->app->resourcePath('views'),
            $this->app->path(),
        ];
    }

    /** @return list<string> labels that modules declare in etc/ and that are translated when shown */
    private function declared(): array
    {
        $found = [];
        $collect = function (array $items) use (&$collect, &$found): void {
            foreach ($items as $key => $value) {
                if (is_array($value)) {
                    $collect($value);
                } elseif (is_string($value) && in_array($key, ['title', 'label', 'comment', 'description', 'subject'], true)) {
                    $found[] = $value;
                }
            }
        };
        foreach (['menu.php', 'acl.php', 'settings.php', 'emails.php', 'cache.php'] as $file) {
            $collect(array_values($this->modules->collect($file)));
        }
        foreach ($this->cache->types() as $type) {
            array_push($found, $type->label, $type->description);
        }

        return $found;
    }

    /** @return array<string, string> the lines of a group file as "group.key" */
    private function lines(string $locale, string $group): array
    {
        $lines = Arr::except($this->loader()->load($locale, $group), ['attributes', 'custom']);

        return array_filter(Arr::dot($lines, "{$group}."), is_string(...));
    }

    private function loader(): TranslationLoader
    {
        $loader = $this->app->make('translation.loader');

        return $loader instanceof TranslationLoader ? $loader : throw new \LogicException('The translation loader of Cosmos was replaced.');
    }
}
