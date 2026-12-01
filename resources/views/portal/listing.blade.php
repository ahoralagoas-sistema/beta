@extends('portal.layout')

@section('body')
    @isset($section)<p class="eyebrow">{{ $section }}</p>@endisset
    <h1 class="listing-title">{{ $title }}</h1>

    @if($items === null)
        <p>Informe o que você quer encontrar.</p>
    @elseif($items->isEmpty())
        <p class="message">{{ isset($q) ? 'Nenhuma notícia corresponde à busca.' : 'Nenhuma notícia publicada.' }}</p>
    @else
        <div class="news-grid">
            @foreach($items as $item)
                <article class="story{{ $lead && $loop->first && $items->onFirstPage() ? ' leading' : '' }}">
                    @if($item->cover)
                        <a href="/noticias/{{ $item->slug }}" tabindex="-1" aria-hidden="true">
                            <picture>
                                <source media="(min-width: 900px)" srcset="/imagens/{{ $item->cover }}/m/webp" type="image/webp">
                                <img src="/imagens/{{ $item->cover }}/s/webp" alt="" @unless($loop->first) loading="lazy" @endunless width="640" height="360">
                            </picture>
                        </a>
                    @endif
                    <div class="story-info">
                        @if($item->eyebrow)<p class="eyebrow">{{ $item->eyebrow }}</p>@endif
                        <h2><a href="/noticias/{{ $item->slug }}">{{ $item->title }}</a></h2>
                        @if($item->subtitle)<p class="subline">{{ $item->subtitle }}</p>@endif
                        <time datetime="{{ $item->published_at->toAtomString() }}">{{ $item->published_at->copy()->timezone(\App\Modules\Editorial\Article::EDITORIAL_TIMEZONE)->format('d/m/Y') }}</time>
                    </div>
                </article>
            @endforeach
        </div>
        @if($items->hasPages())
            <nav aria-label="Paginação de notícias" class="pages">
                @if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Anteriores</a>@endif
                <span>Página {{ $items->currentPage() }} de {{ $items->lastPage() }}</span>
                @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Próximas</a>@endif
            </nav>
        @endif
    @endif
@endsection
