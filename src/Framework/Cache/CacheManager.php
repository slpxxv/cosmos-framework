<?php

declare(strict_types=1);

namespace Cosmos\Framework\Cache;

use Closure;
use Cosmos\Framework\Module\ModuleRegistry;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\QueryException;
use InvalidArgumentException;

final class CacheManager
{
    /** Entries left behind by a flush expire and can be pruned. */
    private const int LIFETIME = 2_592_000;

    private const array CORE_TYPES = [
        'config' => ['label' => 'Configuration', 'description' => 'Merged system settings and module defaults.'],
        'layout' => ['label' => 'Layouts', 'description' => 'Merged layout files per handle and theme.'],
        'structure' => ['label' => 'Module declarations', 'description' => 'Menus, ACL resources and settings structure collected from modules.'],
        'translations' => ['label' => 'Translations', 'description' => 'Texts changed in the administration.'],
        'page' => ['label' => 'Full page', 'description' => 'Rendered storefront pages, one copy per customer segment.'],
    ];

    /** @var array<string, CacheType>|null */
    private ?array $types = null;

    /** @var array<string, array{enabled: bool, invalidated: bool}>|null */
    private ?array $state = null;

    /** @var array<string, int> */
    private array $generations = [];

    public function __construct(
        private readonly Repository $store,
        private readonly ModuleRegistry $modules,
        private readonly string $stateFile,
    ) {}

    /** @return array<string, CacheType> */
    public function types(): array
    {
        if ($this->types === null) {
            $this->types = [];
            $declared = [self::CORE_TYPES, ...array_values($this->modules->collect('cache.php'))];
            foreach ($declared as $group) {
                foreach ($group as $code => $type) {
                    $this->types[$code] = new CacheType($code, $type['label'] ?? $code, $type['description'] ?? '');
                }
            }
        }

        return $this->types;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function remember(string $type, string $key, Closure $callback): mixed
    {
        if (! $this->isEnabled($type)) {
            return $callback();
        }

        try {
            $cacheKey = $this->key($type, $key);
            $cached = $this->store->get($cacheKey);
        } catch (QueryException) {
            return $callback();
        }

        if ($cached !== null) {
            return $cached;
        }

        $value = $callback();
        $this->store->put($cacheKey, $value, self::LIFETIME);

        return $value;
    }

    /** The start of every key of the current generation of a type. */
    public function keyPrefix(string $type): string
    {
        return $this->key($type, '');
    }

    public function get(string $type, string $key): mixed
    {
        return $this->isEnabled($type) ? $this->store->get($this->key($type, $key)) : null;
    }

    public function put(string $type, string $key, mixed $value, int $seconds): void
    {
        if ($this->isEnabled($type)) {
            $this->store->put($this->key($type, $key), $value, $seconds);
        }
    }

    public function flushTags(string ...$tags): void
    {
        foreach ($tags as $tag) {
            $this->store->forever($this->tagKey($tag), bin2hex(random_bytes(8)));
        }
    }

    public function tagVersion(string $tag): string
    {
        return (string) $this->store->get($this->tagKey($tag), '');
    }

    /**
     * @param  list<string>  $tags
     * @return array<string, string>
     */
    public function tagVersions(array $tags): array
    {
        $found = $tags === [] ? [] : $this->store->many(array_map($this->tagKey(...), $tags));

        $versions = [];
        foreach ($tags as $tag) {
            $versions[$tag] = (string) ($found[$this->tagKey($tag)] ?? '');
        }

        return $versions;
    }

    private function tagKey(string $tag): string
    {
        return 'cosmos:tag:'.$tag;
    }

    public function forget(string $type, string $key): void
    {
        $this->store->forget($this->key($type, $key));
    }

    public function flush(string ...$types): void
    {
        if (array_intersect($types, ['config', 'layout', 'structure', 'translations']) !== []) {
            $types = array_values(array_unique([...$types, 'page']));
        }

        foreach ($types ?: array_keys($this->types()) as $type) {
            $this->assertType($type);
            $this->generations[$type] = $this->generation($type) + 1;
            $this->store->forever($this->generationKey($type), $this->generations[$type]);
            $this->writeState($type, invalidated: false);
        }
    }

    public function invalidate(string $type): void
    {
        $this->writeState($type, invalidated: true);
    }

    public function isEnabled(string $type): bool
    {
        return $this->state()[$type]['enabled'] ?? true;
    }

    public function isInvalidated(string $type): bool
    {
        return $this->state()[$type]['invalidated'] ?? false;
    }

    public function setEnabled(string $type, bool $enabled): void
    {
        $this->writeState($type, enabled: $enabled);
        if (! $enabled) {
            $this->flush($type);
        }
    }

    private function key(string $type, string $key): string
    {
        return sprintf('cosmos:%s:%d:%s', $type, $this->generation($type), $key);
    }

    private function generation(string $type): int
    {
        if (isset($this->generations[$type])) {
            return $this->generations[$type];
        }

        if (! isset(self::CORE_TYPES[$type])) {
            return $this->generations[$type] = (int) $this->store->get($this->generationKey($type), 1);
        }

        $types = array_keys(array_diff_key(self::CORE_TYPES, $this->generations));
        $found = $this->store->many(array_map($this->generationKey(...), $types));
        foreach ($types as $core) {
            $this->generations[$core] = (int) ($found[$this->generationKey($core)] ?? 1);
        }

        return $this->generations[$type];
    }

    private function generationKey(string $type): string
    {
        return "cosmos:{$type}:generation";
    }

    private function assertType(string $type): void
    {
        if (! isset($this->types()[$type])) {
            throw new InvalidArgumentException(sprintf('Unknown cache type "%s".', $type));
        }
    }

    /** @return array<string, array{enabled: bool, invalidated: bool}> */
    private function state(): array
    {
        $this->state ??= is_file($this->stateFile)
            ? (array) json_decode((string) file_get_contents($this->stateFile), true)
            : [];

        return $this->state;
    }

    private function writeState(string $type, ?bool $enabled = null, ?bool $invalidated = null): void
    {
        $this->assertType($type);
        $state = $this->state();
        $current = $state[$type] ?? ['enabled' => true, 'invalidated' => false];
        $state[$type] = [
            'enabled' => $enabled ?? $current['enabled'],
            'invalidated' => $invalidated ?? $current['invalidated'],
        ];

        if ($state === $this->state) {
            return;
        }

        $this->state = $state;
        if (! is_dir(dirname($this->stateFile))) {
            mkdir(dirname($this->stateFile), 0755, true);
        }
        file_put_contents($this->stateFile, json_encode($state, JSON_PRETTY_PRINT));
    }
}
