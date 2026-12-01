<nav aria-label="Localização no portal" class="breadcrumbs">
    <ol>
        @foreach($breadcrumbs as $crumb)
            <li>
                @if($loop->last)
                    <span aria-current="page">{{ $crumb['label'] }}</span>
                @else
                    <a href="{{ $crumb['path'] }}">{{ $crumb['label'] }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
