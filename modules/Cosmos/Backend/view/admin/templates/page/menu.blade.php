<nav class="sidenav" aria-label="{{ __('Main') }}">
    @foreach ($block->getItems() as $item)
        @if ($item->hasChildren())
            <details class="sidenav__section" @if ($item->active) open @endif>
                <summary class="sidenav__item{{ $item->active ? ' is-active' : '' }}">
                    <svg class="sidenav__icon" aria-hidden="true"><use href="#i-{{ $item->icon ?? 'box' }}" /></svg>
                    <span class="sidenav__label">{{ $item->title }}</span>
                    <svg class="sidenav__chevron" aria-hidden="true"><use href="#i-caret" /></svg>
                </summary>
                <div class="sidenav__sub">
                    @foreach ($block->getGroups($item) as $group)
                        @if ($group['title'])
                            <span class="sidenav__caption">{{ $group['title'] }}</span>
                        @endif
                        @foreach ($group['items'] as $link)
                            <a
                                class="sidenav__link{{ $link->active ? ' is-active' : '' }}"
                                href="{{ $link->url() }}"
                                data-palette="{{ $item->title }}{{ $group['title'] ? ' / '.$group['title'] : '' }}"
                                @if ($link->active) aria-current="page" @endif
                            >{{ $link->title }}</a>
                        @endforeach
                    @endforeach
                </div>
            </details>
        @else
            <a
                class="sidenav__item{{ $item->active ? ' is-active' : '' }}"
                href="{{ $item->url() }}"
                data-palette=""
                @if ($item->active) aria-current="page" @endif
            >
                <svg class="sidenav__icon" aria-hidden="true"><use href="#i-{{ $item->icon ?? 'box' }}" /></svg>
                <span class="sidenav__label">{{ $item->title }}</span>
            </a>
        @endif
    @endforeach
</nav>
