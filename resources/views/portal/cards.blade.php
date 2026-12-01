<div class="news-grid">
    @foreach($items as $item)
        <article class="story{{ $lead && $loop->first && ($firstPage ?? true) ? ' leading' : '' }}">
            @if($item->cover)
                <a href="{{ ($preview ?? false) ? '/admin/artigos/'.$item->id.'/previa' : '/noticias/'.$item->slug }}" tabindex="-1" aria-hidden="true">
                    <picture>
                        <source media="(min-width: 900px)" srcset="{{ ($preview ?? false) ? '/admin/midia/'.$item->cover.'/arquivo/m/webp' : '/imagens/'.$item->cover.'/m/webp' }}" type="image/webp">
                        <img src="{{ ($preview ?? false) ? '/admin/midia/'.$item->cover.'/arquivo/s/webp' : '/imagens/'.$item->cover.'/s/webp' }}" alt="" @unless($loop->first) loading="lazy" @endunless width="640" height="360">
                    </picture>
                </a>
            @endif
            <div class="story-info">
                @if($item->eyebrow)<p class="eyebrow">{{ $item->eyebrow }}</p>@endif
                @if($sectionCards ?? false)
            <h3><a href="{{ ($preview ?? false) ? '/admin/artigos/'.$item->id.'/previa' : '/noticias/'.$item->slug }}">{{ $item->title }}</a></h3>
            @else
            <h2><a href="{{ ($preview ?? false) ? '/admin/artigos/'.$item->id.'/previa' : '/noticias/'.$item->slug }}">{{ $item->title }}</a></h2>
            @endif
                @if($item->subtitle)<p class="subline">{{ $item->subtitle }}</p>@endif
                <time datetime="{{ $item->published_at->toAtomString() }}">{{ $item->published_at->copy()->timezone(\App\Modules\Editorial\Article::EDITORIAL_TIMEZONE)->format('d/m/Y') }}</time>
            </div>
        </article>
    @endforeach
</div>
