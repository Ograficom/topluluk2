@extends('layouts.app')

@section('r6', '1')
@section('title', '#'.$tag)
@section('description', 'OgraFi üzerinde #'.$tag.' etiketiyle yayınlanan yazılar.')
@section('canonical', route('tags.show', ['tag' => $tagRecord->slug]))
@section('robots', $posts->total() > 0 ? 'index,follow' : 'noindex,follow')

@section('content')
    @php(\App\Support\ViewerState::prime($posts->pluck('id')))
    @include('r6.sayfa-basi', ['ikon' => 'hash', 'baslik' => '#'.$tag, 'aciklama' => 'Bu etiketle yayınlanan yazılar.', 'sagMetin' => 'Tüm etiketler', 'sagUrl' => route('tags.index')])
    @forelse ($posts as $post)
        @include('posts._card', ['post' => $post])
        @if ((($posts instanceof \Illuminate\Pagination\AbstractPaginator ? ($posts->firstItem() ?? 1) - 1 : 0) + $loop->iteration) % 4 === 0)
            @include('partials.shop-featured-feed')
        @endif
    @empty
        @include('r6.bos', ['ikon' => 'hash', 'baslik' => 'Bu etikette henüz yazı yok', 'dugme' => 'Tüm etiketler', 'url' => route('tags.index')])
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
