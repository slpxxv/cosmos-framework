<a class="workspace" href="{{ route('admin.dashboard') }}">
    <span class="workspace__mark" aria-hidden="true">
        <svg viewBox="0 0 32 32" width="18" height="18">
            <circle cx="16" cy="16" r="6" fill="currentColor" />
            <ellipse cx="16" cy="16" rx="14" ry="5.5" fill="none" stroke="currentColor" stroke-width="2" transform="rotate(-28 16 16)" />
        </svg>
    </span>
    <span class="workspace__text">
        <span class="workspace__name">{{ $site_name }}</span>
        <span class="workspace__env">{{ app()->environment() }}</span>
    </span>
</a>
