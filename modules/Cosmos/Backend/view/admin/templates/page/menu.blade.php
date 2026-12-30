<nav class="menu" aria-label="{{ __('Main') }}">
    @foreach ($block->getSections() as $section)
        @php(['item' => $item, 'url' => $url, 'groups' => $groups] = $section)
        <div class="menu__section{{ $item->active ? ' is-active is-open' : '' }}">
            <a
                class="menu__root"
                href="{{ $url }}"
                @if ($groups === []) data-palette="" @endif
                @if ($item->active) aria-current="{{ $groups === [] ? 'page' : 'true' }}" @endif
            >
                <svg class="menu__icon" aria-hidden="true"><use href="#i-{{ $item->icon ?? 'box' }}" /></svg>
                <span>{{ $item->title }}</span>
            </a>
            @if ($groups !== [])
                <button
                    type="button"
                    class="menu__toggle"
                    aria-expanded="{{ $item->active ? 'true' : 'false' }}"
                    aria-controls="menu-panel-{{ $loop->index }}"
                >
                    <svg class="menu__icon" aria-hidden="true"><use href="#i-{{ $item->icon ?? 'box' }}" /></svg>
                    <span>{{ $item->title }}</span>
                    <svg class="menu__chevron" aria-hidden="true"><use href="#i-caret" /></svg>
                </button>
                <div class="menu__panel" id="menu-panel-{{ $loop->index }}">
                    <span class="menu__heading">{{ $item->title }}</span>
                    @foreach ($groups as $group)
                        <div class="menu__group">
                            @if ($group['title'])
                                <span class="menu__caption">{{ $group['title'] }}</span>
                            @endif
                            @foreach ($group['items'] as $link)
                                <a
                                    class="menu__link{{ $link->active ? ' is-active' : '' }}"
                                    href="{{ $link->url() }}"
                                    data-palette="{{ $item->title }}{{ $group['title'] ? ' / '.$group['title'] : '' }}"
                                    @if ($link->active) aria-current="page" @endif
                                >{{ $link->title }}</a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
</nav>
