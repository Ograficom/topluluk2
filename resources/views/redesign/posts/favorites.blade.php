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
        <section class="kart bos">
            <img src="{{ asset('assets/redesign/empty-bookmarks.svg') }}?v=2" alt="" width="64" height="64" decoding="async" draggable="false" aria-hidden="true" style="display:block;width:64px;height:64px;max-width:100%;object-fit:contain;flex-shrink:0;margin:0 auto 4px;">
            <b>Henüz kayıtlı yazı yok</b>
            <p>Yazıların altındaki yer imi simgesiyle favorilerine ekleyebilirsin.</p>
            <a class="mavi" href="{{ route('posts.index') }}">Yazıları keşfet</a>
        </section>
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
