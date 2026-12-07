@extends('layouts.app')

@section('title', 'Son yazılar')

@section('content')
    <section class="hero">
        <h1 class="h2 hero__title">Son yazılar</h1>
        <div class="speedbar">
            <a href="{{ route('posts.index') }}">OgraFi</a>
            <span>/</span>
            <span>Son yayınlar</span>
        </div>
    </section>
    @forelse ($posts as $post)
        @include('posts._card', ['post' => $post])
        @if ((($posts instanceof \Illuminate\Pagination\AbstractPaginator ? ($posts->firstItem() ?? 1) - 1 : 0) + $loop->iteration) % 4 === 0)
            @include('partials.shop-featured-feed')
        @endif
    @empty
        <section class="card card-body empty-state"><h2 class="h4">Henüz yayın yok</h2></section>
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
