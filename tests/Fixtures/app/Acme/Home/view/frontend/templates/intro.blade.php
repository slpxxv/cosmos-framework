<section class="intro">
    <h1>{{ $site_name }}</h1>
    <p>{{ $text }}</p>
    <p><a href="{{ $admin_url }}">{{ $admin_label }} →</a></p>
    @if ($reports)
        <ul>
            @foreach ($reports as $report)
                <li><a href="{{ $report['url'] }}">{{ $report['label'] }}</a></li>
            @endforeach
        </ul>
    @endif
</section>
