<main class="error-page">
    <p class="error-page__code">{{ __('Error :code', ['code' => $status]) }}</p>
    <h1 class="error-page__title">{{ $title }}</h1>
    <p class="error-page__message">{{ $message }}</p>
    @if ($actions !== [])
        <p class="error-page__actions">
            @foreach ($actions as $action)
                <a
                    class="error-page__button{{ $loop->first ? ' error-page__button--primary' : '' }}"
                    href="{{ $action['url'] }}"
                >{{ $action['label'] }}</a>
            @endforeach
        </p>
    @endif
</main>
