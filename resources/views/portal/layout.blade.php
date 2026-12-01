<!doctype html>
<html lang="pt-BR" data-theme="{{ $tenant->portal_theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="{{ $seo['indexable'] ? 'index, follow' : 'noindex, nofollow' }}">
    <title>{{ $seo['seoTitle'] }} | {{ $tenant->name }}</title>
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    <link rel="alternate" type="application/rss+xml" title="{{ $tenant->name }}" href="/rss.xml">
    <meta property="og:title" content="{{ $seo['seoTitle'] }}">
    <meta property="og:type" content="{{ $seo['kind'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    <meta property="og:site_name" content="{{ $tenant->name }}">
    <meta property="og:locale" content="pt_BR">
    @if($seo['description'])
        <meta name="description" content="{{ $seo['description'] }}">
        <meta property="og:description" content="{{ $seo['description'] }}">
    @endif
    @if(!empty($seo['image']))
        <meta property="og:image" content="{{ $seo['image'] }}">
    @endif
    @if(!empty($seo['schema']))
        <script type="application/ld+json">{!! json_encode($seo['schema'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
    @endif
    @vite('resources/css/portal.css')
</head>
<body>
<a href="#conteudo" class="skip">Pular para o conteúdo</a>
<header class="masthead">
    <div class="container masthead-inner">
        <a href="/" class="wordmark">{{ $tenant->name }}</a>
        @if($tenant->tagline)<p>{{ $tenant->tagline }}</p>@endif
    </div>
</header>
<div class="menu-wrapper">
    <div class="container utilities">
        @if($menu !== [])
            <nav aria-label="Menu principal">
                @foreach($menu as $link)
                    <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                @endforeach
                @if(config('publisher.count_reads'))<a href="/mais-lidas">Mais lidas</a>@endif
            </nav>
        @else
            <nav aria-label="Menu principal">
                <a href="/">Início</a>
                @if(config('publisher.count_reads'))<a href="/mais-lidas">Mais lidas</a>@endif
            </nav>
        @endif
        <form action="/busca" method="get" class="search">
            <label for="busca" class="sr-only">Buscar no portal</label>
            <input id="busca" type="search" name="q" maxlength="120" placeholder="Buscar no portal" value="{{ $q ?? '' }}">
            <button>Buscar</button>
        </form>
    </div>
</div>
@if(isset($breaking))
    <div class="breaking">
        <div class="container"><strong>Última hora</strong>
            <a href="{{ ($preview ?? false) ? '/admin/artigos/'.$breaking->id.'/previa' : '/noticias/'.$breaking->slug }}">{{ $breaking->title }}</a>
        </div>
    </div>
@endif
<main class="container main" id="conteudo">
    @if($preview ?? false)<p class="message">Prévia privada da home.</p>@endif
    @yield('body')
</main>
<footer class="footer">
    <div class="container">
        <a href="/" class="footer-name">{{ $tenant->name }}</a>
        @if($tenant->newsletter_url)<a href="{{ $tenant->newsletter_url }}" rel="noopener noreferrer">Assinar newsletter</a>@endif
        <a href="/admin/login">Acesso à redação</a>
    </div>
</footer>
</body>
</html>
