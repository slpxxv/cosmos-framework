@php($rows = $block->pageData('rows'))
@php($locale = $block->pageData('locale'))
@php($keyword = $block->pageData('keyword'))
@php($missing = $block->pageData('missing'))
<div class="grid">
    <form class="grid__toolbar" method="get" action="{{ route('admin.translations.index') }}">
        <select class="select select--small grid__mass" name="locale" data-autosubmit aria-label="{{ __('Language') }}">
            @foreach ($block->pageData('languages') as $code => $language)
                <option value="{{ $code }}" @selected($locale === $code)>{{ $language }}</option>
            @endforeach
        </select>
        <label class="grid__search">
            <svg aria-hidden="true"><use href="#i-search" /></svg>
            <input
                class="input"
                type="search"
                name="q"
                value="{{ $keyword }}"
                placeholder="{{ __('Search') }}"
                aria-label="{{ __('Search') }}"
            />
        </label>
        <label class="check">
            <input type="checkbox" name="missing" value="1" data-autosubmit @checked($missing) />
            <span>{{ __('Missing only') }}</span>
        </label>
        <span class="grid__count">{{ trans_choice('{1} 1 phrase|[0,*] :count phrases', $rows->total(), ['count' => number_format($rows->total())]) }}</span>
        @if ($keyword !== '' || $missing)
            <a
                class="btn btn--ghost btn--small"
                href="{{ route('admin.translations.index', ['locale' => $locale]) }}"
            >{{ __('Clear filters') }}</a>
        @endif
        <button type="submit" hidden></button>
    </form>

    <div class="grid__scroll">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('Phrase') }}</th>
                    <th>{{ __('Translation') }}</th>
                    <th>{{ __('Source') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $phrase)
                    @php($url = route('admin.translations.edit', [$locale, $phrase->id]))
                    <tr class="is-clickable" data-href="{{ $url }}">
                        <td>
                            <a href="{{ $url }}">{{ $phrase->source }}</a>
                            @if ($phrase->key !== $phrase->source)
                                <br
                                /><code>{{ $phrase->key }}</code>
                            @endif
                        </td>
                        <td lang="{{ $locale }}">{{ $phrase->text() ?? '—' }}</td>
                        <td>
                            @if ($phrase->custom !== null)
                                <span class="badge badge--ok">{{ __('Panel') }}</span>
                            @elseif ($phrase->missing)
                                <span class="badge badge--warn">{{ __('Missing') }}</span>
                            @else
                                <span class="badge badge--off">{{ __('File') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="table__empty" colspan="3">{{ __('No records match the current filters.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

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
