<?php

declare(strict_types=1);

namespace Cosmos\Config\Application\Service;

use Cosmos\Config\Domain\Model\ConfigPath;
use Cosmos\Config\Domain\Structure\Field;
use Cosmos\Config\Domain\Structure\Group;
use Cosmos\Config\Domain\Structure\Section;
use Cosmos\Config\Domain\Structure\SettingsStructure;
use Cosmos\Config\Domain\Structure\Tab;
use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Module\ModuleRegistry;
use InvalidArgumentException;

final class StructureBuilder
{
    /** @var array<string, SettingsStructure> by locale: the labels are translated */
    private array $structures = [];

    public function __construct(
        private readonly ModuleRegistry $modules,
        private readonly CacheManager $cache,
    ) {}

    public function get(): SettingsStructure
    {
        $locale = app()->getLocale();
        if (isset($this->structures[$locale])) {
            return $this->structures[$locale];
        }

        $raw = $this->cache->remember('structure', 'settings', fn () => $this->merge());

        return $this->structures[$locale] = $this->build($raw);
    }

    /** @return array{tabs: array<string, array>, sections: array<string, array>} */
    private function merge(): array
    {
        $merged = ['tabs' => [], 'sections' => []];
        foreach ($this->modules->collect('settings.php') as $declaration) {
            $merged = array_replace_recursive($merged, $declaration);
        }

        return $merged;
    }

    /** @param array{tabs: array<string, array>, sections: array<string, array>} $raw */
    private function build(array $raw): SettingsStructure
    {
        $sectionsByTab = [];
        foreach ($raw['sections'] as $sectionId => $section) {
            $groups = [];
            foreach ($section['groups'] ?? [] as $groupId => $group) {
                $fields = [];
                foreach ($group['fields'] ?? [] as $fieldId => $field) {
                    $fields[$fieldId] = $this->field($sectionId, $groupId, $fieldId, $field);
                }
                $groups[$groupId] = new Group(
                    id: $groupId,
                    label: __($group['label'] ?? $groupId),
                    sort: (int) ($group['sort'] ?? 0),
                    comment: (string) __($group['comment'] ?? ''),
                    fields: self::sorted($fields),
                    expanded: (bool) ($group['expanded'] ?? true),
                );
            }

            $tab = $section['tab'] ?? 'general';
            $sectionsByTab[$tab][$sectionId] = new Section(
                id: $sectionId,
                label: __($section['label'] ?? $sectionId),
                tab: $tab,
                sort: (int) ($section['sort'] ?? 0),
                acl: $section['acl'] ?? 'Cosmos_Config::config',
                groups: self::sorted($groups),
            );
        }

        $tabs = [];
        foreach ($sectionsByTab as $tabId => $sections) {
            $tab = $raw['tabs'][$tabId] ?? [];
            $tabs[$tabId] = new Tab($tabId, __($tab['label'] ?? ucfirst($tabId)), (int) ($tab['sort'] ?? 0), self::sorted($sections));
        }

        return new SettingsStructure(self::sorted($tabs));
    }

    /** @param array<string, mixed> $field */
    private function field(string $section, string $group, string $id, array $field): Field
    {
        $type = $field['type'] ?? 'text';
        if (! in_array($type, Field::TYPES, true)) {
            throw new InvalidArgumentException(sprintf('Setting %s/%s/%s has unknown type "%s".', $section, $group, $id, $type));
        }

        return new Field(
            id: $id,
            path: ConfigPath::of($section, $group, $id),
            label: __($field['label'] ?? $id),
            type: $type,
            sort: (int) ($field['sort'] ?? 0),
            comment: (string) __($field['comment'] ?? ''),
            source: $field['source'] ?? null,
            processor: $field['processor'] ?? null,
            rules: array_values((array) ($field['rules'] ?? [])),
            depends: (array) ($field['depends'] ?? []),
            placeholder: (string) ($field['placeholder'] ?? ''),
            sensitive: (bool) ($field['sensitive'] ?? $type === 'password'),
        );
    }

    /**
     * @template T of object
     *
     * @param  array<string, T>  $items
     * @return array<string, T>
     */
    private static function sorted(array $items): array
    {
        uasort($items, fn (object $a, object $b) => $a->sort <=> $b->sort);

        return $items;
    }
}
