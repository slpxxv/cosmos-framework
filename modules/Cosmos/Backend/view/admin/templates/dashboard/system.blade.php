<section class="panel">
    <header class="panel__head"><h2 class="panel__title">{{ __('System') }}</h2></header>
    <dl class="kv">
        @foreach ($block->getRows() as $label => $value)
            <dt>{{ $label }}</dt>
            <dd><code>{{ $value }}</code></dd>
        @endforeach
    </dl>
</section>
