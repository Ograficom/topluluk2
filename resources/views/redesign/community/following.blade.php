@extends('layouts.app')

@section('r6', '1')
@section('title', 'Takip akışı')

@section('content')
    @php(\App\Support\ViewerState::prime($posts->pluck('id')))
    @forelse ($posts as $post)
        @include('posts._card', ['post' => $post])
        @if ((($posts instanceof \Illuminate\Pagination\AbstractPaginator ? ($posts->firstItem() ?? 1) - 1 : 0) + $loop->iteration) % 4 === 0)
            @include('partials.shop-featured-feed')
        @endif
    @empty
        <section class="kart bos">
            <img src="{{ asset('assets/redesign/empty-following.svg') }}?v=trace-2" alt="" width="96" height="96" decoding="async" draggable="false" aria-hidden="true" style="display:block;width:96px;height:auto;aspect-ratio:1;max-width:100%;object-fit:contain;flex-shrink:0;margin:0 auto 4px;">
            <b>Akışın henüz boş</b>
            <p>İlgi duyduğun yazarları takip ettiğinde yazıları burada görünecek.</p>
            <a class="mavi" href="{{ route('members.index') }}">Yazarları keşfet</a>
        </section>
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
