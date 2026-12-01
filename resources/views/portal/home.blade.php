@extends('portal.layout')

@section('body')
    <h1 class="sr-only">Início</h1>
    @foreach($blocks as $block)
        <section class="home-section">
            <h2 class="listing-title">{{ $block['title'] }}</h2>
            @include('portal.cards', ['items' => $block['items'], 'lead' => false, 'sectionCards' => true])
        </section>
    @endforeach
    @unless($preview ?? false)
        <p><a href="/noticias" class="all-news">Ver todas as notícias</a></p>
    @endunless
@endsection
