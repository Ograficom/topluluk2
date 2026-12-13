@extends('layouts.app')

@section('r6', '1')
@section('title', '#'.$tag)
@section('description', 'OgraFi üzerinde #'.$tag.' etiketiyle yayınlanan yazılar.')
@section('canonical', route('tags.show', ['tag' => $tagRecord->slug]))
{{-- İnce etiket sayfaları (az yazı) dizine alınmaz ama bağlantıları izlenir; bkz. config/seo.php tag_min_posts. --}}
@section('robots', \App\Support\TopicLinks::tagIsIndexable($tagRecord) ? 'index,follow' : 'noindex,follow')

@section('content')
    @php
        \App\Support\ViewerState::prime($posts->pluck('id'));
        $r6EtiketTakip = auth()->check() && auth()->user()->followedTags()->whereKey($tagRecord->id)->exists();
        $r6EtiketTakipci = $tagRecord->followers()->count();
    @endphp
    <section class="kart bas-k r6-etiket-bas">
        <span class="ikon-k r6-etiket-gorsel"><img src="{{ asset('assets/redesign/tag-icon.svg') }}?v=1" alt="" width="40" height="40" decoding="async" draggable="false" aria-hidden="true"></span>
        <div class="bk-ic">
            <h1>#{{ $tag }}</h1>
            <p>Bu etiketle yayınlanan yazılar.@if ($r6EtiketTakipci > 0) <span class="r6-etiket-takipci">{{ number_format($r6EtiketTakipci, 0, ',', '.') }} takipçi</span>@endif</p>
        </div>
        <div class="r6-etiket-eylem">
            <a class="gri" href="{{ route('tags.index') }}">Tüm etiketler</a>
            @auth
                <form action="{{ route('tags.follow', ['tag' => $tagRecord->slug]) }}" method="POST" data-r6-gecis data-r6-alan="tag_following" data-r6-durum="{{ $r6EtiketTakip ? '1' : '0' }}" data-r6-acik="Takip ediliyor" data-r6-kapali="Takip et">
                    @csrf
                    <button type="submit" @class(['mavi', 'abone', 'oldu' => $r6EtiketTakip]) aria-pressed="{{ $r6EtiketTakip ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">{{ $r6EtiketTakip ? 'Takip ediliyor' : 'Takip et' }}</span></button>
                </form>
            @else
                <a class="mavi abone" href="{{ route('login') }}"><x-redesign.icon name="plus" />Takip et</a>
            @endauth
        </div>
    </section>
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
