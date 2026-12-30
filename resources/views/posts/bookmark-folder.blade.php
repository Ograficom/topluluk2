{{-- Herkese açık favori klasörü (BookmarkFolderController@show). --}}
@extends('layouts.app')
@section('r6', '1')
@section('title', $folder->name.' — '.$owner->displayName())
@section('description', $owner->displayName().' kullanıcısının "'.$folder->name.'" klasöründe kaydettiği yazılar.')
@section('robots', 'noindex,follow')

@section('content')
    @php(\App\Support\ViewerState::prime($posts->pluck('id')))
    <section class="kart bas-k" data-r6-folder-skeleton>
        <div class="bk-ic">
            <h1>{{ $folder->name }}</h1>
            <p><a href="{{ route('profiles.show', $owner) }}">{{ $owner->displayName() }}</a> · {{ number_format($posts->total(), 0, ',', '.') }} yazı @unless ($folder->is_public)· Gizli klasör @endunless</p>
        </div>
        @if ($folder->is_public)
            <button type="button" class="gri" data-r6-kopyala="{{ $folder->publicUrl() }}"><x-redesign.icon name="share-2" /><span>Paylaş</span></button>
        @endif
    </section>
    @if ($savedReels->isNotEmpty())
        @include('reels._kaydedilenler')
    @endif

    @forelse ($posts as $post)
        @include('posts._card', ['post' => $post])
    @empty
        {{-- Boş durum: Favoriler sayfasıyla aynı boyutta (64px) görsel. --}}
        @if ($savedReels->isEmpty())
        <section class="kart bos">
            <img src="{{ asset('assets/redesign/empty-folder-posts.webp') }}?v=1" alt="" width="64" height="64" decoding="async" draggable="false" aria-hidden="true" style="display:block;width:64px;height:64px;max-width:100%;object-fit:contain;flex-shrink:0;margin:0 auto 4px;">
            <b>Bu klasörde henüz yazı yok</b>
        </section>
        @endif
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
