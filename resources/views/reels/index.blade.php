@extends('layouts.app')

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('r6-sag-yok', '1')
@section('title', 'Reels')
@section('description', 'OgraFi topluluğunun paylaştığı videolar ve seçilmiş kısa videolar tek akışta.')
@section('canonical', route('reels.index'))

@section('content')
    <link rel="stylesheet" href="{{ asset('assets/redesign/reels.css') }}?v={{ @filemtime(public_path('assets/redesign/reels.css')) }}">
    @if ($ads->isNotEmpty())<link rel="stylesheet" href="{{ asset('assets/redesign/reels-kart.css') }}?v={{ @filemtime(public_path('assets/redesign/reels-kart.css')) }}">@endif
    <h1 class="reels-baslik">Reels</h1>
    @if ($items->isEmpty())
        <section class="kart bos reels-bos">
            <h2>Henüz reels yok</h2>
            <p>Videolu bir yazı paylaşıldığında burada görünür.</p>
        </section>
    @else
        <section class="reels" aria-label="Reels akışı" data-reels data-surum="{{ \App\Support\ReelFeed::version() }}" data-adres="{{ route('reels.index') }}" data-sayfa="{{ $page }}" data-devam="{{ $more ? '1' : '0' }}">
            <div class="reels-liste" data-reels-liste tabindex="0">
                @include('reels._items', ['items' => $items, 'acilis' => true])
            </div>
            {{-- Ses kutusu: açık videonun plağının yanına reels.js taşır. --}}
            <div class="ses-kutu" data-reels-ses>
                <b data-ses-ad></b>
                <label class="ses-duzey"><x-redesign.icon name="volume-2" /><input type="range" min="0" max="100" step="1" value="0" data-reel-duzey aria-label="Ses düzeyi"></label>
                <a data-ses-kullan href="#"><x-redesign.icon name="music" /><span></span></a>
                <small data-ses-not></small>
            </div>
            <template data-reels-iskelet><div class="reel iskelet-sira" data-tur="youtube" aria-hidden="true">@include('reels._iskelet')</div></template>
            <template data-ry-iskelet><div class="ry-iskelet" aria-hidden="true">@foreach ([[82, 0], [96, 58], [64, 0], [90, 44], [76, 0]] as [$r6Bir, $r6Iki])<div class="ry"><i class="isk-av"></i><div class="ry-g"><i style="width:112px"></i><i style="width:{{ $r6Bir }}%"></i>@if ($r6Iki)<i style="width:{{ $r6Iki }}%"></i>@endif<i style="width:74px"></i></div></div>@endforeach</div></template>
            <div class="reels-ust">
                <a href="{{ route('posts.index') }}" data-reels-kapat aria-label="Reels'i kapat"><x-redesign.icon name="x" /></a>
            </div>
            <div class="reels-gezin">
                <button type="button" data-reels-git="-1" aria-label="Önceki video"><x-redesign.icon name="arrow-up" /></button>
                <button type="button" data-reels-git="1" aria-label="Sonraki video"><x-redesign.icon name="arrow-up" /></button>
            </div>
            @if ($ads->isNotEmpty())
                <template data-reels-kartlar>@foreach ($ads as $ad)@include('reels._kart', ['ad' => $ad])@endforeach</template>
            @endif
            <button type="button" class="reels-perde" data-reels-yorum-kapat tabindex="-1" aria-label="Yorumları kapat" hidden></button>
            <section class="reels-yorum" data-reels-yorum @if (request()->boolean('yorum')) data-acilis @endif role="dialog" aria-label="Yorumlar" hidden>
                <div class="reels-yorum-bas">
                    <b>Yorumlar <small data-ry-sayi></small></b>
                    <button type="button" data-reels-yorum-kapat aria-label="Yorumları kapat"><x-redesign.icon name="x" /></button>
                </div>
                <div class="reels-yorum-liste" data-ry-liste aria-live="polite"></div>
                @auth
                    <form data-ry-form>
                        <div class="ry-yanit" data-ry-yanit hidden><span></span><button type="button" data-ry-vazgec aria-label="Yanıttan vazgeç"><x-redesign.icon name="x" /></button></div>
                        <div class="ry-yanit" data-ry-dosya hidden><span></span><button type="button" data-ry-dosya-sil aria-label="Videoyu kaldır"><x-redesign.icon name="x" /></button></div>
                        <label class="ry-video-ekle" data-ry-video-ekle title="Video ekle" hidden><input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" aria-label="Yanıta video ekle"><x-redesign.icon name="video" /></label>
                        <textarea name="body" rows="1" maxlength="1000" placeholder="Yorum yaz…" aria-label="Yorum yaz"></textarea>
                        <button type="submit" aria-label="Yorumu gönder"><x-redesign.icon name="arrow-up" /></button>
                    </form>
                @else
                    <a class="reels-yorum-giris" href="{{ route('login') }}">Yorum yazmak için giriş yap</a>
                @endauth
            </section>
        </section>
        <script src="{{ asset('assets/redesign/reels.js') }}?v={{ @filemtime(public_path('assets/redesign/reels.js')) }}" defer></script>
    @endif
@endsection
