@extends('layouts.app')

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', \App\Support\ReelSound::name($source))
@section('description', \App\Support\ReelSound::name($source).' kullanılan videolar.')
@section('canonical', route('reels.sound', $source->id))

@php
    $r6Kapak = $source->coverImageUrl();
    $r6Sahibi = auth()->check() && ((int) auth()->id() === (int) $source->user_id || auth()->user()->is_admin);
@endphp

@section('content')
    <link rel="stylesheet" href="{{ asset('assets/redesign/reels-ses.css') }}?v={{ @filemtime(public_path('assets/redesign/reels-ses.css')) }}">
    <section class="kart rs-bas">
        <button type="button" class="rs-plak" data-rs-dinle="{{ \App\Support\ReelSound::url($source) }}" aria-pressed="false" aria-label="Sesi dinle">
            @if ($r6Kapak)<img src="{{ $r6Kapak }}" alt="">@elseif ($source->user)<x-redesign.avatar :user="$source->user" :size="60" />@endif
            <span class="rs-oynat" aria-hidden="true"><svg viewBox="0 0 24 24"><path class="rs-bas-i" d="M7 5.2v13.6a1 1 0 0 0 1.5.86l11-6.8a1 1 0 0 0 0-1.72l-11-6.8A1 1 0 0 0 7 5.2z"/><path class="rs-dur-i" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg></span>
        </button>
        <div class="rs-ad">
            <h1>Özgün ses</h1>
            <p>@if ($source->user)<a href="{{ route('profiles.show', $source->user) }}">{{ $source->user->displayName() }}</a> · @endif{{ number_format($videos->total(), 0, ',', '.') }} video</p>
        </div>
        @if ($usable)
            @auth
                <button type="button" class="mavi" data-rs-ac aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="rs-form"><x-redesign.icon name="video" />Bu sesi kullan</button>
            @else
                <a class="mavi" href="{{ route('login') }}"><x-redesign.icon name="video" />Bu sesi kullan</a>
            @endauth
        @endif
    </section>

    @if (session('status'))<p class="kart rs-not" role="status">{{ session('status') }}</p>@endif
    @unless ($usable)<p class="kart rs-not">Sahibi bu sesin yeni videolarda kullanılmasına izin vermiyor.</p>@endunless

    @if ($usable && auth()->check())
        <form class="kart rs-form" id="rs-form" action="{{ route('reels.sound.store', $source->id) }}" method="POST" enctype="multipart/form-data" data-rs-form @unless ($errors->any()) hidden @endunless>
            @csrf
            <label class="rs-dosya">
                <input type="file" name="video_file" accept="video/mp4,video/webm,video/quicktime,video/x-matroska" required>
                <x-redesign.icon name="video" /><b data-rs-dosya-ad>Video seç</b><span>MP4, WEBM veya MOV · En fazla 100 MB</span>
            </label>
            <video data-rs-onizleme muted loop playsinline hidden></video>
            <label class="et" for="rs-baslik">Başlık</label>
            <input class="girdi" id="rs-baslik" name="title" type="text" maxlength="255" value="{{ old('title') }}" placeholder="Videonu kısaca anlat" required>
            <p class="rs-bilgi">Videonun kendi sesi kapanır, yerine bu ses çalar.</p>
            <p class="hata-m" data-rs-hata role="alert" @unless ($errors->any()) hidden @endunless>{{ $errors->first() }}</p>
            <button type="submit" class="mavi"><span data-rs-gonder>Paylaş</span></button>
        </form>
    @endif

    @if ($r6Sahibi)
        <form class="kart rs-izin" action="{{ route('reels.sound.permission', $source->id) }}" method="POST">
            @csrf
            <div><b>Sesin yeniden kullanımı</b><span>{{ $source->allow_sound_reuse ? 'Açık: üyeler bu sesle video paylaşabilir.' : 'Kapalı: yeni video yapılamaz, eskiler kalır.' }}</span></div>
            <input type="hidden" name="allow" value="{{ $source->allow_sound_reuse ? 0 : 1 }}">
            <button type="submit" class="gri">{{ $source->allow_sound_reuse ? 'Kapat' : 'İzin ver' }}</button>
        </form>
    @endif

    <section class="kart rs-izgara" aria-label="Bu sesi kullanan videolar">
        @foreach ($videos as $video)
            @php($r6Poster = ! auth()->user()?->show_adult_content && in_array($video->coverImageUrl(), (array) $video->adultImageUrls(), true) ? null : $video->coverImageUrl())
            <a href="{{ route('reels.index', ['r' => 'post-'.$video->id]) }}" aria-label="{{ $video->title }}">
                @if ($r6Poster)<img src="{{ $r6Poster }}" alt="" loading="lazy" decoding="async">@else<video src="{{ asset('storage/'.$video->video_path) }}#t=0.1" muted playsinline preload="metadata" tabindex="-1" aria-hidden="true"></video>@endif
                @if ($video->id === $source->id)<small>Özgün</small>@endif
                <span>{{ $video->user?->displayName() }}</span>
            </a>
        @endforeach
    </section>
    @if ($videos->hasPages())<nav class="sayfala rs-sayfa" aria-label="Sayfalar">@if ($videos->previousPageUrl())<a class="gri" href="{{ $videos->previousPageUrl() }}">Önceki</a>@endif @if ($videos->nextPageUrl())<a class="gri" href="{{ $videos->nextPageUrl() }}">Sonraki</a>@endif</nav>@endif
    <script src="{{ asset('assets/redesign/reels-ses.js') }}?v={{ @filemtime(public_path('assets/redesign/reels-ses.js')) }}" defer></script>
@endsection
