@php($grid = $block->getGrid())
@php($rows = $block->getRows())
@php([$sort, $dir] = $block->getSort())
<div class="grid">
    <form class="grid__toolbar" method="get" action="{{ $block->resetUrl() }}">
        @if ($grid->searchable())
            <label class="grid__search">
                <svg aria-hidden="true"><use href="#i-search" /></svg>
                <input
                    class="input"
                    type="search"
                    name="q"
                    value="{{ $block->getKeyword() }}"
                    placeholder="{{ __('Search') }}"
                    aria-label="{{ __('Search') }}"
                />
            </label>
        @endif
        <span class="grid__count">{{ trans_choice('{0} No records|{1} 1 record|[2,*] :count records', $rows->total(), ['count' => number_format($rows->total())]) }}</span>
        @if ($block->hasFilters())
            <a class="btn btn--ghost btn--small" href="{{ $block->resetUrl() }}">{{ __('Clear filters') }}</a>
        @endif
        <input type="hidden" name="sort" value="{{ $sort }}" /><input type="hidden" name="dir" value="{{ $dir }}" />
        <button type="submit" hidden></button>
    </form>

    <div class="grid__scroll">
        <table class="table">
            <thead>
                <tr>
                    @foreach ($block->getColumns() as $column)
                        <th
                            class="table__th--{{ $column->align }}"
                            @if ($sort === $column->key) aria-sort="{{ $dir === 'asc' ? 'ascending' : 'descending' }}" @endif
                        >
                            @if ($column->sortable)
                                <a
                                    class="table__sort{{ $sort === $column->key ? ' is-sorted is-'.$dir : '' }}"
                                    href="{{ $block->sortUrl($column) }}"
                                    >{{ $column->label }}<svg aria-hidden="true"><use href="#i-sort" /></svg
                                ></a>
                            @else
                                {{ $column->label }}
                            @endif
                        </th>
                    @endforeach
                    <th class="table__th--right"><span class="visually-hidden">{{ __('Actions') }}</span></th>
                </tr>
                @if ($block->hasFilterRow())
                    <tr class="table__filters">
                        @foreach ($block->getColumns() as $column)
                            <td>
                                @if ($column->filter === 'select')
                                    <select
                                        class="select select--small"
                                        name="filter[{{ $column->key }}]"
                                        form="{{ $block->getNameInLayout() }}-filters"
                                        data-autosubmit
                                        aria-label="{{ $column->label }}"
                                    >
                                        <option value="">{{ __('Any') }}</option>
                                        @foreach ($column->filterOptions as $value => $label)
                                            <option
                                                value="{{ $value }}"
                                                @selected($block->filterValue($column) === (string) $value)
                                            >
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                @elseif ($column->filter === 'text')
                                    <input
                                        class="input input--small"
                                        type="text"
                                        name="filter[{{ $column->key }}]"
                                        value="{{ $block->filterValue($column) }}"
                                        form="{{ $block->getNameInLayout() }}-filters"
                                        aria-label="{{ $column->label }}"
                                    />
                                @endif
                            </td>
                        @endforeach
                        <td class="table__td--right">
                            <button class="btn btn--small" form="{{ $block->getNameInLayout() }}-filters">
                                {{ __('Apply') }}
                            </button>
                        </td>
                    </tr>
                @endif
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    @php($url = $grid->rowUrl($row))
                    <tr @if ($url) class="is-clickable" data-href="{{ $url }}" @endif>
                        @foreach ($block->getColumns() as $column)
                            <td class="table__td--{{ $column->align }}">{!! $column->render($row) !!}</td>
                        @endforeach
                        <td class="table__td--right table__actions">
                            @foreach ($grid->rowActions($row) as $action)
                                <a href="{{ $action['url'] }}">{{ $action['label'] }}</a>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="table__empty" colspan="{{ count($block->getColumns()) + 1 }}">
                            {{ $grid->emptyText() }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <form id="{{ $block->getNameInLayout() }}-filters" method="get" action="{{ $block->resetUrl() }}">
        <input type="hidden" name="q" value="{{ $block->getKeyword() }}" />
        <input type="hidden" name="sort" value="{{ $sort }}" /><input type="hidden" name="dir" value="{{ $dir }}" />
    </form>

    @if ($rows->hasPages())
        <nav class="pager" aria-label="{{ __('Pages') }}">
            <span class="pager__info">{{ __('Page :page of :last', ['page' => $rows->currentPage(), 'last' => $rows->lastPage()]) }}</span>
            <a
                class="btn btn--small"
                @if ($rows->onFirstPage()) aria-disabled="true" @else href="{{ $rows->previousPageUrl() }}" @endif
            >{{ __('Previous') }}</a>
            <a
                class="btn btn--small"
                @if (! $rows->hasMorePages()) aria-disabled="true" @else href="{{ $rows->nextPageUrl() }}" @endif
            >{{ __('Next') }}</a>
        </nav>
    @endif
</div>
