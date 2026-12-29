<?php

declare(strict_types=1);

namespace Cosmos\Translation\Tests;

use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Translation\PhraseScanner;
use Cosmos\Framework\Translation\TranslationLoader;
use Cosmos\Translation\Application\Service\PhraseCatalog;
use Illuminate\Support\Arr;
use Tests\TestCase;

/** Every phrase of the framework has a Polish text, and nothing Polish is left without a phrase. */
final class CompletenessTest extends TestCase
{
    /** Keys that Laravel asks for itself, so the scanner cannot find them. */
    private const array OF_LARAVEL = [
        'The given data was invalid.', '(and :count more error)', '(and :count more errors)',
    ];

    public function test_every_phrase_of_the_framework_is_translated(): void
    {
        $missing = array_values(array_diff($this->phrases(), array_keys($this->polish())));

        $this->assertSame([], $missing);
    }

    public function test_no_translation_is_left_over_or_declared_twice_differently(): void
    {
        $polish = $this->polish();

        $this->assertSame([], array_values(array_diff(array_keys($polish), $this->phrases(), self::OF_LARAVEL)));

        $seen = [];
        foreach ($this->files() as $file) {
            foreach ($this->read($file) as $phrase => $text) {
                $this->assertSame($seen[$phrase] ??= $text, $text, "\"{$phrase}\" differs in {$file}");
                $this->assertNotSame('', trim($text), "\"{$phrase}\" is empty in {$file}");
            }
        }
    }

    public function test_placeholders_are_kept(): void
    {
        foreach ($this->polish() as $phrase => $text) {
            $this->assertSame($this->placeholders((string) $phrase), $this->placeholders($text), (string) $phrase);
        }
    }

    public function test_the_messages_of_laravel_are_translated(): void
    {
        foreach (TranslationLoader::GROUPS as $group) {
            $english = $this->lines('en', $group);
            $polish = $this->lines('pl', $group);

            $this->assertNotSame([], $english);
            $this->assertSame([], array_keys(array_diff_key($english, $polish)), $group);
            foreach ($english as $key => $text) {
                $this->assertNotSame($text, $polish[$key], "{$group}.{$key}");
                $this->assertSame($this->placeholders($text), $this->placeholders($polish[$key]), "{$group}.{$key}");
            }
        }
    }

    /** @return list<string> the phrases of the code and the declarations of the framework, without those of the tests */
    private function phrases(): array
    {
        $root = dirname(__DIR__, 4);
        $modules = array_values(array_map(fn ($module) => $module->path, $this->app->make(ModuleRegistry::class)->enabled()));
        $own = array_filter($modules, fn (string $path) => str_starts_with($path, "{$root}/modules/"));
        $scanned = $this->app->make(PhraseScanner::class)->scan(["{$root}/src/Framework", "{$root}/themes", ...array_values($own)]);

        $declared = new \ReflectionMethod(PhraseCatalog::class, 'declared');

        return array_values(array_unique(array_filter([
            ...$scanned,
            ...$declared->invoke($this->app->make(PhraseCatalog::class)),
        ], fn (string $phrase) => $phrase !== '')));
    }

    /** @return list<string> */
    private function files(): array
    {
        $root = dirname(__DIR__, 4);

        return [TranslationLoader::PATH.'/pl.json', ...glob("{$root}/modules/Cosmos/*/i18n/pl.json") ?: []];
    }

    /** @return array<string, string> */
    private function read(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return array<string, string> */
    private function polish(): array
    {
        return array_merge(...array_map($this->read(...), $this->files()));
    }

    /** @return array<string, string> */
    private function lines(string $locale, string $group): array
    {
        $lines = $this->app->make('translation.loader')->load($locale, $group);

        return array_filter(Arr::dot(Arr::except($lines, ['attributes', 'custom'])), is_string(...));
    }

    /** @return list<string> */
    private function placeholders(string $text): array
    {
        preg_match_all('/(?<![\w:]):[a-z_]+/', $text, $found);
        $names = array_unique($found[0]);
        sort($names);

        return $names;
    }
}
