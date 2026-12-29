<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Block\Widget;

use Cosmos\Backend\UI\Grid\Column;
use Cosmos\Backend\UI\Grid\GridDefinition;
use Cosmos\Backend\UI\Grid\GridExtension;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use LogicException;

class Grid extends Template
{
    private ?LengthAwarePaginator $rows = null;

    /** @var array{GridDefinition, list<Column>}|null */
    private ?array $columns = null;

    /** @var array{GridDefinition, list<GridExtension>}|null */
    private ?array $extensions = null;

    public function __construct(FileResolver $files, TemplateEngine $engine, private readonly Request $request)
    {
        parent::__construct($files, $engine);
        $this->template = 'Cosmos_Backend::widget/grid';
    }

    public function getGrid(): GridDefinition
    {
        $grid = $this->getData('grid');

        return $grid instanceof GridDefinition
            ? $grid
            : throw new LogicException(sprintf('Block "%s" needs a "grid" argument extending %s.', $this->nameInLayout, GridDefinition::class));
    }

    /** @return list<Column> */
    public function getColumns(): array
    {
        $grid = $this->getGrid();
        if ($this->columns !== null && $this->columns[0] === $grid) {
            return $this->columns[1];
        }

        $columns = $grid->columns();
        foreach ($this->extensions() as $extension) {
            $columns = $extension->columns($columns);
        }
        $this->columns = [$grid, $columns];

        return $columns;
    }

    /** @return list<GridExtension> */
    private function extensions(): array
    {
        $grid = $this->getGrid();
        if ($this->extensions !== null && $this->extensions[0] === $grid) {
            return $this->extensions[1];
        }

        $extensions = [];
        foreach (app(ModuleRegistry::class)->collect('grids.php') as $grids) {
            foreach ($grids[$grid::class] ?? [] as $class) {
                $extensions[] = app($class);
            }
        }
        $this->extensions = [$grid, $extensions];

        return $extensions;
    }

    public function getRows(): LengthAwarePaginator
    {
        if ($this->rows !== null) {
            return $this->rows;
        }

        $grid = $this->getGrid();
        $query = $grid->query();
        foreach ($this->extensions() as $extension) {
            $query = $extension->query($query);
        }

        $keyword = trim($this->getKeyword());
        if ($keyword !== '' && $grid->searchable() !== []) {
            $query->where(function ($q) use ($grid, $keyword): void {
                foreach ($grid->searchable() as $column) {
                    $this->contains($q, $column, $keyword, 'or');
                }
            });
        }

        foreach ($this->getColumns() as $column) {
            $value = $this->filterValue($column);
            if ($column->filter === null || $value === '') {
                continue;
            }
            $column->filter === 'select'
                ? $query->where($column->key, $value)
                : $this->contains($query, $column->key, $value);
        }

        [$sort, $dir] = $this->getSort();
        $query->orderBy($sort, $dir);

        return $this->rows = $query->paginate($grid->perPage())->withQueryString();
    }

    /** @return array{0: string, 1: string} */
    public function getSort(): array
    {
        [$defaultSort, $defaultDir] = $this->getGrid()->defaultSort();
        $sortable = array_map(fn (Column $c) => $c->key, array_filter($this->getColumns(), fn (Column $c) => $c->sortable));

        $sort = $this->param('sort', $defaultSort);
        $dir = strtolower($this->param('dir', $defaultDir)) === 'asc' ? 'asc' : 'desc';

        return in_array($sort, $sortable, true) || $sort === $defaultSort ? [$sort, $dir] : [$defaultSort, $defaultDir];
    }

    public function sortUrl(Column $column): string
    {
        [$sort, $dir] = $this->getSort();
        $next = $sort === $column->key && $dir === 'asc' ? 'desc' : 'asc';

        return $this->request->fullUrlWithQuery(['sort' => $column->key, 'dir' => $next, 'page' => null]);
    }

    public function filterValue(Column $column): string
    {
        $value = data_get($this->request->query('filter'), $column->key);

        return is_string($value) ? trim($value) : '';
    }

    public function getKeyword(): string
    {
        return $this->param('q');
    }

    public function hasFilters(): bool
    {
        return $this->getKeyword() !== '' || array_filter((array) $this->request->query('filter', [])) !== [];
    }

    public function hasFilterRow(): bool
    {
        return array_filter($this->getColumns(), fn (Column $c) => $c->filter !== null) !== [];
    }

    public function resetUrl(): string
    {
        return $this->request->url();
    }

    /** Case-insensitive "contains" that treats % and _ literally on every database. */
    private function contains(Builder $query, string $column, string $term, string $boolean = 'and'): void
    {
        $column = $query->getQuery()->getGrammar()->wrap($column);
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $query->whereRaw("lower({$column}) like lower(?) escape '!'", [$pattern], $boolean);
    }

    private function param(string $key, string $default = ''): string
    {
        $value = $this->request->query($key);

        return is_string($value) ? $value : $default;
    }
}
