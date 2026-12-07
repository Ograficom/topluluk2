@extends('layouts.app')

@section('r6', '1')
@section('title', 'Son yazılar')

@section('content')
    @php(\App\Support\ViewerState::prime($posts->pluck('id')))
    @include('r6.sayfa-basi', ['ikon' => 'newspaper', 'baslik' => 'Son yazılar', 'aciklama' => 'En yeni yayınlar.'])
    @forelse ($posts as $post)
        @include('posts._card', ['post' => $post])
        @if ((($posts instanceof \Illuminate\Pagination\AbstractPaginator ? ($posts->firstItem() ?? 1) - 1 : 0) + $loop->iteration) % 4 === 0)
            @include('partials.shop-featured-feed')
        @endif
    @empty
        @include('r6.bos', ['ikon' => 'newspaper', 'baslik' => 'Henüz yayın yok'])
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
