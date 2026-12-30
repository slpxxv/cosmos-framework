<a class="workspace" href="{{ route('admin.dashboard') }}">
    <span class="workspace__mark" aria-hidden="true">
        <svg viewBox="0 0 32 32" width="18" height="18">
            <circle cx="16" cy="16" r="6" fill="currentColor" />
            <ellipse cx="16" cy="16" rx="14" ry="5.5" fill="none" stroke="currentColor" stroke-width="2" transform="rotate(-28 16 16)" />
        </svg>
    </span>
    <span class="workspace__name">{{ $site_name }}</span>
</a>
<button type="button" class="menu-button" aria-expanded="false" aria-controls="shell-nav" data-menu-button>
    <span class="visually-hidden">{{ __('Menu') }}</span>
    <svg class="menu-button__open" aria-hidden="true"><use href="#i-menu" /></svg>
    <svg class="menu-button__close" aria-hidden="true"><use href="#i-close" /></svg>
</button>
