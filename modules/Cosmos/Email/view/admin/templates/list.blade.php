<div class="grid">
    <div class="grid__scroll">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('E-mail') }}</th>
                    <th>{{ __('Subject') }}</th>
                    <th>{{ __('Text') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($block->pageData('emails') as $row)
                    <tr class="is-clickable" data-href="{{ route('admin.email-templates.edit', $row['email']->code) }}">
                        <td>
                            <a href="{{ route('admin.email-templates.edit', $row['email']->code) }}">{{ __($row['email']->label) }}</a>
                        </td>
                        <td>{{ __($row['email']->subject) }}</td>
                        <td>{{ $row['edited'] ? __('Edited') : __('Original') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
