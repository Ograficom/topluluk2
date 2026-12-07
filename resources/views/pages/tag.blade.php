@extends('layouts.app')

@section('title', '#'.$tag)
@section('description', 'OgraFi üzerinde #'.$tag.' etiketiyle yayınlanan yazılar.')
@section('canonical', route('tags.show', ['tag' => $tagRecord->slug]))
@section('robots', $posts->total() > 0 ? 'index,follow' : 'noindex,follow')

@section('content')
    <section class="hero">
        <h1 class="h2 hero__title">#{{ $tag }}</h1>
        <div class="speedbar">
            <a href="{{ route('posts.index') }}">OgraFi</a>
            <span>/</span>
            <a href="{{ route('tags.index') }}">Etiket bulutu</a>
            <span>/</span>
            <span>{{ $tag }}</span>
        </div>
    </section>
    @forelse ($posts as $post)
        @include('posts._card', ['post' => $post])
        @if ((($posts instanceof \Illuminate\Pagination\AbstractPaginator ? ($posts->firstItem() ?? 1) - 1 : 0) + $loop->iteration) % 4 === 0)
            @include('partials.shop-featured-feed')
        @endif
    @empty
        <section class="card card-body empty-state"><h2 class="h4">Bu etikette henüz yazı yok</h2></section>
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
