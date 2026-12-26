<section class="figures" aria-label="{{ __('Overview') }}">
    @foreach ($block->getFigures() as $figure)
        <div class="figure figure--{{ $figure['state'] }}">
            <span class="figure__label">{{ $figure['label'] }}</span>
            <span class="figure__value">{{ $figure['value'] }}</span>
            <span class="figure__hint">{{ $figure['hint'] }}</span>
        </div>
    @endforeach
</section>
