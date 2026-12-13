<h1 class="heading__title">{{ $block->getTitle() }}</h1>
@if ($subtitle = $block->pageData('subtitle'))
    <p class="heading__subtitle">{{ $subtitle }}</p>
@endif
