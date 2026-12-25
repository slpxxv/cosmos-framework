<nav class="section-tabs" aria-label="{{ __('Settings sections') }}">
    @foreach ($block->getTabs() as $tab)
        <div class="section-tabs__group">
            <span class="section-tabs__caption">{{ $tab->label }}</span>
            @foreach ($tab->sections as $section)
                <a
                    href="{{ route('admin.config.edit', $section->id) }}"
                    class="section-tabs__tab{{ $block->isCurrent($section) ? ' is-current' : '' }}"
                    @if ($block->isCurrent($section)) aria-current="page" @endif
                >{{ $section->label }}</a>
            @endforeach
        </div>
    @endforeach
</nav>
