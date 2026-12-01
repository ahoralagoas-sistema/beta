<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prévia · {{ $article->title }}</title>
    <style>
        body { margin: 0; color: #17242d; background: #fff; font: 1.125rem/1.65 system-ui, sans-serif; overflow-wrap: anywhere; }
        header, article { max-width: 46rem; margin: 0 auto; padding: 1.5rem; }
        header { font-size: .9rem; font-weight: 700; color: #20584e; }
        h1 { line-height: 1.15; font-size: clamp(2rem, 5vw, 3.5rem); margin: .5rem 0; }
        a { color: #20584e; }
        img, iframe { max-width: 100%; }
        iframe { width: 100%; border: 0; aspect-ratio: 16 / 9; height: auto; }
        figure, blockquote { margin-inline: 0; }
        figcaption { color: #505d66; font-size: .9rem; }
        aside, blockquote { padding: .75rem 1rem; background: #edf7f4; border-left: .25rem solid #20584e; }
        table { border-collapse: collapse; }
        td, th { padding: .5rem; border: 1px solid #9baaba; }
        .table { overflow-x: auto; }
        .plain-text { white-space: pre-wrap; }
    </style>
</head>
<body>
<header>Prévia privada de rascunho</header>
<main>
    <article>
        @if($article->eyebrow)<p>{{ $article->eyebrow }}</p>@endif
        <h1>{{ $article->title }}</h1>
        @if($article->subtitle)<p>{{ $article->subtitle }}</p>@endif
        @if($formatted !== null)
            {!! $formatted !!}
        @elseif($article->body)
            <div class="plain-text">{{ $article->body }}</div>
        @else
            <p>Este rascunho está sem texto.</p>
        @endif
    </article>
</main>
</body>
</html>
