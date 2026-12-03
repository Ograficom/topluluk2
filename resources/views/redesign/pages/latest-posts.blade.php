@extends('layouts.app')

@section('r6', '1')
@section('title', 'Son yazılar')

@section('content')
    @php(\App\Support\ViewerState::prime($posts->pluck('id')))
    @include('r6.sayfa-basi', ['ikon' => 'newspaper', 'baslik' => 'Son yazılar', 'aciklama' => 'En yeni yayınlar.'])
    @forelse ($posts as $post)
        @include('posts._card', ['post' => $post])
    @empty
        @include('r6.bos', ['ikon' => 'newspaper', 'baslik' => 'Henüz yayın yok'])
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
