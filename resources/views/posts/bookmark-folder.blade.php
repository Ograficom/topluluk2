{{-- Herkese açık favori klasörü (BookmarkFolderController@show). --}}
@extends('layouts.app')
@section('r6', '1')
@section('title', $folder->name.' — '.$owner->displayName())
@section('description', $owner->displayName().' kullanıcısının "'.$folder->name.'" klasöründe kaydettiği yazılar.')
@section('robots', 'noindex,follow')

@section('content')
    @php(\App\Support\ViewerState::prime($posts->pluck('id')))
    <section class="kart bas-k">
        <span class="ikon-k"><x-redesign.icon name="folder" /></span>
        <div class="bk-ic">
            <h1>{{ $folder->name }}</h1>
            <p><a href="{{ route('profiles.show', $owner) }}">{{ $owner->displayName() }}</a> · {{ number_format($posts->total(), 0, ',', '.') }} yazı @unless ($folder->is_public)· Gizli klasör @endunless</p>
        </div>
        @if ($folder->is_public)
            <button type="button" class="gri" data-r6-kopyala="{{ $folder->publicUrl() }}"><x-redesign.icon name="share-2" /><span>Paylaş</span></button>
        @endif
    </section>
    @forelse ($posts as $post)
        @include('posts._card', ['post' => $post])
    @empty
        @include('redesign.r6.bos', ['ikon' => 'folder', 'baslik' => 'Bu klasörde henüz yazı yok'])
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
