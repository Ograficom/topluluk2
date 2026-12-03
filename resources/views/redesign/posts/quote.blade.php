@extends('layouts.app')

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', 'Yorumla yeniden paylaş')
@section('robots', 'noindex,follow')

@section('content')
    <section class="kart bolum-k post-quote-composer">
        <a class="geri-l" href="{{ route('posts.show', $source) }}"><x-redesign.icon name="arrow-left" />Yazıya dön</a>
        <h1>Yorumla yeniden paylaş</h1>
        <p class="acik">Düşünceni yaz, yazı senin yorumunla birlikte paylaşılsın.</p>
        <form method="POST" action="{{ route('posts.reposts.toggle', $source) }}">
            @csrf
            <div class="alan">
                <label class="et" for="quote-comment">Yorumun</label>
                <textarea class="girdi" id="quote-comment" name="quote_comment" rows="5" maxlength="5000" required placeholder="Bu gönderi hakkında ne düşünüyorsun?" autofocus>{{ old('quote_comment') }}</textarea>
                @error('quote_comment')<p class="hata-m" role="alert"><x-redesign.icon name="circle-alert" />{{ $message }}</p>@enderror
            </div>
            @include('posts._quoted-post', ['source' => $source])
            <div class="dug-sira">
                <a class="gri b" href="{{ route('posts.show', $source) }}">Vazgeç</a>
                <button class="mavi b" type="submit"><x-redesign.icon name="repeat-2" />Yeniden paylaş</button>
            </div>
        </form>
    </section>
@endsection
