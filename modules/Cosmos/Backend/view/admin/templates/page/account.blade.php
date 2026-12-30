@php($user = $block->getUser())
@if ($user)
    <div class="account">
        <button type="button" class="account__button" popovertarget="account-menu">
            <span aria-hidden="true">{{ $block->getInitials() }}</span>
            <span class="visually-hidden">{{ __('Account') }}: {{ $user->name }}</span>
        </button>
        <div class="account__menu" id="account-menu" popover>
            <span class="account__name">{{ $user->name }}</span>
            <span class="account__email">{{ $user->email }}</span>
            <span class="account__site">{{ $site_name }} · {{ app()->environment() }}</span>
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="btn">
                    <svg aria-hidden="true"><use href="#i-exit" /></svg>
                    {{ __('Sign out') }}
                </button>
            </form>
        </div>
    </div>
@endif
