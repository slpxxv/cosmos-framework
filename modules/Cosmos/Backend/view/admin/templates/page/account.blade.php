@php($user = $block->getUser())
@if ($user)
    <div class="account">
        <span class="account__avatar" aria-hidden="true">{{ $block->getInitials() }}</span>
        <span class="account__text">
            <span class="account__name">{{ $user->name }}</span>
            <span class="account__email">{{ $user->email }}</span>
        </span>
        <form method="post" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="icon-btn" title="{{ __('Sign out') }}" aria-label="{{ __('Sign out') }}">
                <svg aria-hidden="true"><use href="#i-exit" /></svg>
            </button>
        </form>
    </div>
@endif
