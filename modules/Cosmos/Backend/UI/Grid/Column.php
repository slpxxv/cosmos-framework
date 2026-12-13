<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Grid;

use Closure;

final class Column
{
    public bool $sortable = false;

    public ?string $filter = null;

    /** @var array<string|int, string> */
    public array $filterOptions = [];

    public string $type = 'text';

    /** @var array<string|int, array{0: string, 1: string}> */
    public array $badges = [];

    public ?Closure $formatter = null;

    public string $align = 'left';

    private function __construct(public readonly string $key, public readonly string $label) {}

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    public function sortable(bool $sortable = true): self
    {
        $this->sortable = $sortable;

        return $this;
    }

    /** @param array<string|int, string> $options */
    public function filter(string $type = 'text', array $options = []): self
    {
        $this->filter = $type;
        $this->filterOptions = $options;

        return $this;
    }

    /** @param array<string|int, array{0: string, 1: string}> $badges */
    public function badge(array $badges): self
    {
        $this->type = 'badge';
        $this->badges = $badges;

        return $this;
    }

    public function datetime(): self
    {
        $this->type = 'datetime';

        return $this;
    }

    public function numeric(): self
    {
        $this->align = 'right';

        return $this;
    }

    /** @param Closure(mixed $row): string $formatter */
    public function format(Closure $formatter): self
    {
        $this->type = 'custom';
        $this->formatter = $formatter;

        return $this;
    }

    public function render(mixed $row): string
    {
        $value = data_get($row, $this->key);

        return match ($this->type) {
            'badge' => $this->renderBadge($value),
            'datetime' => $value === null ? '<span class="muted">—</span>' : sprintf(
                '<time datetime="%s" title="%s">%s</time>',
                e($value->toIso8601String()), e($value->toDateTimeString()), e($value->diffForHumans())
            ),
            'custom' => ($this->formatter)($row),
            default => e((string) $value),
        };
    }

    private function renderBadge(mixed $value): string
    {
        $badge = $this->badges[is_bool($value) ? (int) $value : $value] ?? null;

        return $badge === null
            ? e((string) $value)
            : sprintf('<span class="badge badge--%s">%s</span>', e($badge[1]), e($badge[0]));
    }
}
