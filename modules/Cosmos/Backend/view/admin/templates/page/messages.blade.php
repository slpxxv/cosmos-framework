@foreach ($block->getMessages() as $message)
    <div class="message message--{{ $message['type'] }}" role="{{ $message['type'] === 'error' ? 'alert' : 'status' }}">
        <span class="message__text">{{ $message['text'] }}</span>
        <button type="button" class="message__close" data-dismiss aria-label="{{ __('Dismiss') }}">
            <svg aria-hidden="true"><use href="#i-close" /></svg>
        </button>
    </div>
@endforeach
