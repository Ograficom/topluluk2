@extends('layouts.app')

@section('r6', '1')
@section('title', 'Takip akışı')

@section('content')
    @php(\App\Support\ViewerState::prime($posts->pluck('id')))
    @include('r6.sayfa-basi', ['ikon' => 'user-check', 'baslik' => 'Takip akışı', 'aciklama' => 'Takip ettiğin üyelerin yeni yazıları.'])
    @forelse ($posts as $post)
        @include('posts._card', ['post' => $post])
    @empty
        @include('r6.bos', ['ikon' => 'users', 'baslik' => 'Akışın henüz boş', 'aciklama' => 'İlgi duyduğun yazarları takip ettiğinde yazıları burada görünecek.', 'dugme' => 'Yazarları keşfet', 'url' => route('members.index')])
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
