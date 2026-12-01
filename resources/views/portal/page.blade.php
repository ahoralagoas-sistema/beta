@extends('portal.layout')

@section('body')
<article class="article">
    <header class="article-header"><h1>{{ $title }}</h1></header>
    <p class="prose plain-text">{{ $body }}</p>
</article>
@endsection
