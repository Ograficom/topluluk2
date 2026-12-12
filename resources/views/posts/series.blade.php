{{-- Serinin sayfası (PostSeriesController@show): yazarın bir seride topladığı yazılar, bölüm sırasıyla. --}}
@extends('layouts.app')
@section('r6', '1')
@section('title', $series->title.' — Seri')
@section('description', ($series->user?->displayName() ?? 'OgraFi').' yazarının "'.$series->title.'" serisindeki yazılar.')
@section('canonical', route('series.show', $series))

@section('content')
    @php(\App\Support\ViewerState::prime($posts->pluck('id')))
    <section class="kart bas-k">
        <span class="ikon-k"><x-redesign.icon name="layers" /></span>
        <div class="bk-ic">
            <h1>{{ $series->title }}</h1>
            <p>
                Seri · {{ number_format($posts->total(), 0, ',', '.') }} bölüm
                @if ($series->user) · <a href="{{ route('profiles.show', $series->user) }}">{{ $series->user->displayName() }}</a>@endif
            </p>
        </div>
    </section>
    @forelse ($posts as $post)
        <div class="r6-seri-bolum-bas" aria-hidden="true">Bölüm {{ ($posts->firstItem() ?? 1) + $loop->index }}</div>
        @include('posts._card', ['post' => $post])
    @empty
        @include('redesign.r6.bos', ['ikon' => 'layers', 'baslik' => 'Bu seride henüz yayında yazı yok'])
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
