<section class="panel">
    <header class="panel__head">
        <h2 class="panel__title">{{ __('Recent sign-ins') }}</h2>
        <a href="{{ route('admin.users.index', ['sort' => 'last_login_at', 'dir' => 'desc']) }}">{{ __('All users') }}</a>
    </header>
    @php($users = $block->getUsers())
    @if ($users->isEmpty())
        <p class="panel__empty">{{ __('Nobody has signed in yet.') }}</p>
    @else
        <table class="table">
            <tbody>
                @foreach ($users as $user)
                    <tr class="is-clickable" data-href="{{ route('admin.users.edit', $user) }}">
                        <td><strong>{{ $user->name }}</strong><br /><span class="muted">{{ $user->email }}</span></td>
                        <td>{{ $user->role?->name }}</td>
                        <td class="table__td--right">
                            <time
                                datetime="{{ $user->last_login_at->toIso8601String() }}"
                                title="{{ $user->last_login_at }}"
                            >{{ $user->last_login_at->diffForHumans() }}</time>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
