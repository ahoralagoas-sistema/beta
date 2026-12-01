@extends('portal.layout')

@section('body')
    @isset($section)<p class="eyebrow">{{ $section }}</p>@endisset
    <h1 class="listing-title">{{ $title }}</h1>

    @if($items === null)
        <p>Informe o que você quer encontrar.</p>
    @elseif($items->isEmpty())
        <p class="message">{{ $emptyMessage ?? (isset($q) ? 'Nenhuma notícia corresponde à busca.' : 'Nenhuma notícia publicada.') }}</p>
    @else
        @include('portal.cards', ['firstPage' => $items->onFirstPage()])
        @if($items->hasPages())
            <nav aria-label="Paginação de notícias" class="pages">
                @if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Anteriores</a>@endif
                <span>Página {{ $items->currentPage() }} de {{ $items->lastPage() }}</span>
                @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Próximas</a>@endif
            </nav>
        @endif
    @endif
@endsection
