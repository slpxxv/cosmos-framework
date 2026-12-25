<p>{{ __('Hello :name,', ['name' => $name]) }}</p>
<p>{{ __('Someone asked to reset the password of your account.') }}</p>
<p><a href="{{ $reset_url }}">{{ __('Set a new password') }}</a></p>
<p>
    {{ __('The link works for :minutes minutes. If you did not ask for it, ignore this message.', ['minutes' => $minutes]) }}
</p>
