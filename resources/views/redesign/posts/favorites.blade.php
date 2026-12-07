@extends('layouts.app')

@section('r6', '1')
@section('title', 'Favorilerim')

@section('content')
    @php(\App\Support\ViewerState::prime($posts->pluck('id')))
    @include('r6.sayfa-basi', ['ikon' => 'bookmark', 'baslik' => 'Favorilerim', 'aciklama' => 'Kaydettiğin yazılar.'])
    @forelse ($posts as $post)
        @include('posts._card', ['post' => $post])
        @if ((($posts instanceof \Illuminate\Pagination\AbstractPaginator ? ($posts->firstItem() ?? 1) - 1 : 0) + $loop->iteration) % 4 === 0)
            @include('partials.shop-featured-feed')
        @endif
    @empty
        @include('r6.bos', ['ikon' => 'bookmark', 'baslik' => 'Henüz kayıtlı yazı yok', 'aciklama' => 'Yazıların altındaki yer imi simgesiyle favorilerine ekleyebilirsin.', 'dugme' => 'Yazıları keşfet', 'url' => route('posts.index')])
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
