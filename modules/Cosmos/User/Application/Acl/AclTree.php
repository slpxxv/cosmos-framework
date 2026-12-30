<?php

declare(strict_types=1);

namespace Cosmos\User\Application\Acl;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Module\ModuleRegistry;

final class AclTree
{
    /** @var array<string, array<string, AclNode>> by locale: the labels are translated */
    private array $roots = [];

    public function __construct(
        private readonly ModuleRegistry $modules,
        private readonly CacheManager $cache,
    ) {}

    /** @return array<string, AclNode> */
    public function roots(): array
    {
        $locale = app()->getLocale();
        if (! isset($this->roots[$locale])) {
            $raw = $this->cache->remember('structure', 'acl', function (): array {
                $merged = [];
                foreach ($this->modules->collect('acl.php') as $declaration) {
                    $merged = array_replace_recursive($merged, $declaration);
                }

                return $merged;
            });
            $this->roots[$locale] = $this->build($raw);
        }

        return $this->roots[$locale];
    }

    /** @return list<string> */
    public function ids(): array
    {
        $ids = [];
        $walk = function (array $nodes) use (&$walk, &$ids): void {
            foreach ($nodes as $node) {
                $ids[] = $node->id;
                $walk($node->children);
            }
        };
        $walk($this->roots());

        return $ids;
    }

    public function has(string $id): bool
    {
        return in_array($id, $this->ids(), true);
    }

    /**
     * @param  array<string, array<string, mixed>>  $raw
     * @return array<string, AclNode>
     */
    private function build(array $raw): array
    {
        $nodes = [];
        foreach ($raw as $id => $node) {
            $nodes[$id] = new AclNode(
                id: $id,
                label: (string) __($node['label'] ?? $id),
                sort: (int) ($node['sort'] ?? 0),
                children: $this->build($node['children'] ?? []),
            );
        }
        uasort($nodes, fn (AclNode $a, AclNode $b) => $a->sort <=> $b->sort);

        return $nodes;
    }
}
