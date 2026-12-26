@foreach ($nodes as $node)
    <li>
        <label class="check">
            <input type="checkbox" name="resources[]" value="{{ $node->id }}" @checked($block->isGranted($node->id)) />
            <span>{{ $node->label }}</span><code>{{ $node->id }}</code>
        </label>
        @if ($node->children)
            <ul>
                {!! $block->renderNodes($node->children) !!}
            </ul>
        @endif
    </li>
@endforeach
