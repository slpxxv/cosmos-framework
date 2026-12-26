<nav class="crumbs" aria-label="{{ __('Breadcrumbs') }}">
    <ol>
        @foreach ($block->getCrumbs() as $crumb)
            <li>
                @if ($crumb['url'] && ! $loop->last)
                    <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                @else
                    <span @if ($loop->last) aria-current="page" @endif>{{ $crumb['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
