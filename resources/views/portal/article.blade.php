@extends('portal.layout')

@section('body')
<article class="article">
    @include('portal.breadcrumbs')
    <header class="article-header">
        @if($article->eyebrow)<p class="eyebrow">{{ $article->eyebrow }}</p>@endif
        <h1>{{ $article->title }}</h1>
        @if($article->subtitle)<p class="deck">{{ $article->subtitle }}</p>@endif
        @if($metadata->has('autores'))
            <p class="byline">Por
                @foreach($metadata['autores'] as $author)
                    <a href="/autores/{{ $author->slug }}">{{ $author->name }}</a>@unless($loop->last), @endunless
                @endforeach
            </p>
        @endif
        <p class="date">
            <time datetime="{{ $article->published_at->toAtomString() }}">{{ $article->published_at->copy()->timezone(\App\Modules\Editorial\Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i') }}</time>
        </p>
        @if($metadata->has('editorias') || $metadata->has('municipios'))
            <nav class="article-terms" aria-label="Classificação da notícia">
                @foreach($metadata->except('autores')->flatten(1) as $term)
                    <a href="/{{ $term->kind }}/{{ $term->slug }}">{{ $term->name }}</a>
                @endforeach
            </nav>
        @endif
    </header>
    <div class="prose">
        @if($content !== null)
            {!! $content !!}
        @else
            <p class="plain-text">{{ $article->body }}</p>
        @endif
        @if($corrections->isNotEmpty())
            <aside>
                <h2>Correções</h2>
                @foreach($corrections as $correction)<p>{{ $correction->note }}</p>@endforeach
            </aside>
        @endif
    </div>
</article>
@endsection
