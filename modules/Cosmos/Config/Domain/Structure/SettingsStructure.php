<?php

declare(strict_types=1);

namespace Cosmos\Config\Domain\Structure;

use Cosmos\Config\Domain\Exception\UnknownSetting;

final readonly class SettingsStructure
{
    /** @param array<string, Tab> $tabs */
    public function __construct(public array $tabs) {}

    /** @return array<string, Section> */
    public function sections(): array
    {
        $sections = [];
        foreach ($this->tabs as $tab) {
            $sections += $tab->sections;
        }

        return $sections;
    }

    public function section(string $id): Section
    {
        return $this->sections()[$id] ?? throw new UnknownSetting(sprintf('Settings section "%s" does not exist.', $id));
    }

    public function hasSection(string $id): bool
    {
        return isset($this->sections()[$id]);
    }

    public function field(string $path): ?Field
    {
        [$section, $group, $field] = array_pad(explode('/', $path, 3), 3, '');

        return $this->sections()[$section]->groups[$group]->fields[$field] ?? null;
    }

    public function firstSection(): ?Section
    {
        foreach ($this->tabs as $tab) {
            foreach ($tab->sections as $section) {
                return $section;
            }
        }

        return null;
    }

    public function filter(callable $accept): self
    {
        $tabs = [];
        foreach ($this->tabs as $id => $tab) {
            $sections = array_filter($tab->sections, $accept);
            if ($sections !== []) {
                $tabs[$id] = new Tab($tab->id, $tab->label, $tab->sort, $sections);
            }
        }

        return new self($tabs);
    }
}
