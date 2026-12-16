{{-- Taslaklarım: yazarın taslakları ve ileri tarihe zamanlanmış yazıları (PostController@drafts).
     Satırdaki "Düzenle" yazı penceresini açar; yayın zamanı pencerenin "Yayın ayarları" bölümünden değişir. --}}
@extends('layouts.app')
@section('r6', '1')
@section('title', 'Taslaklarım')
@section('robots', 'noindex,nofollow')

@section('content')
    @if ($posts->isEmpty())
        {{-- Boş durum: Favoriler sayfasıyla aynı boyutta (64px) görsel. --}}
        <section class="kart bos">
            <img src="{{ asset('assets/redesign/empty-drafts.webp') }}?v=1" alt="" width="64" height="64" decoding="async" draggable="false" aria-hidden="true" style="display:block;width:64px;height:64px;max-width:100%;object-fit:contain;flex-shrink:0;margin:0 auto 4px;">
            <b>Taslağın yok</b>
            <p>Yazı penceresinde "Yayın ayarları" bölümünden "Taslak" ya da "Zamanla" seçtiğin yazılar burada durur.</p>
            <a class="mavi" href="{{ route('posts.create') }}">Yazı yaz</a>
        </section>
    @else
        <section class="kart r6-taslak-liste" aria-label="Taslaklar ve zamanlanmış yazılar">
            @foreach ($posts as $post)
                @php
                    $r6Zamanli = $post->isScheduled();
                    $r6Okuma = \App\Support\ReadingTime::label($post);
                @endphp
                <article class="r6-taslak-satir">
                    <span @class(['r6-taslak-ikon', 'zamanli' => $r6Zamanli])><x-redesign.icon :name="$r6Zamanli ? 'calendar-days' : 'notebook-pen'" /></span>
                    <div class="r6-taslak-ic">
                        <a class="r6-taslak-baslik" href="{{ route('posts.show', $post) }}">{{ $post->title ?: 'Başlıksız taslak' }}</a>
                        <span class="r6-taslak-alt">
                            @if ($r6Zamanli)
                                <span class="r6-taslak-cip zamanli"><x-redesign.icon name="clock" /><time datetime="{{ $post->published_at->toAtomString() }}">{{ $post->published_at->copy()->setTimezone($timezone)->locale('tr')->translatedFormat('j M Y, H:i') }}</time></span>
                            @else
                                <span class="r6-taslak-cip"><x-redesign.icon name="pencil" />Taslak</span>
                            @endif
                            <span>Son düzenleme {{ $post->updated_at?->diffForHumans() }}</span>
                            @if ($post->channel)<span>{{ $post->channel->name }}</span>@endif
                            @if ($post->series)<span><x-redesign.icon name="layers" />{{ $post->series->title }}</span>@endif
                            @if ($r6Okuma)<span>{{ $r6Okuma }}</span>@endif
                        </span>
                    </div>
                    <div class="r6-taslak-eylem">
                        <a class="gri" href="{{ route('posts.show', $post) }}" aria-label="Önizle: {{ $post->title }}"><x-redesign.icon name="eye" /><span>Önizle</span></a>
                        <a class="mavi" href="{{ route('posts.edit', $post) }}" data-post-composer-trigger aria-label="Düzenle: {{ $post->title }}"><x-redesign.icon name="pencil" /><span>Düzenle</span></a>
                        <form method="POST" action="{{ route('posts.destroy', $post) }}" data-confirm="Bu taslak kalıcı olarak silinecek." data-confirm-title="Taslak silinsin mi?" data-confirm-ok="Sil" data-confirm-danger>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="yuv r6-taslak-sil" aria-label="Sil: {{ $post->title }}" title="Sil"><x-redesign.icon name="trash-2" /></button>
                        </form>
                    </div>
                </article>
            @endforeach
        </section>
        @include('layouts._pagination', ['paginator' => $posts])
    @endif
@endsection
