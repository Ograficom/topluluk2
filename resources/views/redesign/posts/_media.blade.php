{{--
    Yazının görseli, galerisi ya da videosu (yeni tasarım). Normal fotoğraflar doğrudan dosya adresini açar; panoramalar özel görüntüleyiciyi kullanır.
    18+ yazı, 18+ içeriği açmamış üyeye ve misafire bulanık kapakla gösterilir (.sansur): kutuyu ilk görselin çok bulanık
    kopyası doldurur (.sansur-arka; görsel kutuyu doldurmasa da kenar ya da çerçeve görünmez), kıvılcımları sansur.js
    çizer; kapağa ya da Göster'e basınca açılır. Kapak kalkana dek altındaki bağlantılar klavyeyle açılmaz.
--}}
@php
    $imageSeoDescriptions = $post->imageSeoDescriptions();
    $hasVideo = filled($post->video_path) || filled($post->video_url);
    $videoPoster = ($hideCover ?? false) ? null : $post->coverImageUrl();
    if ($videoPoster && ! auth()->user()?->show_adult_content && in_array($videoPoster, (array) $post->adultImageUrls(), true)) {
        $videoPoster = null;
    }
    $mediaUrls = collect(array_merge(
        (($hideCover ?? false) || $hasVideo) ? [] : array_filter([$post->coverImageUrl()]),
        ($coverOnly ?? false) ? [] : $post->galleryImageUrls(),
    ))->unique()->values();
    $individualAdultUrls = ! auth()->user()?->show_adult_content ? $mediaUrls->intersect($post->adultImageUrls())->values() : collect();
    $mediaGroup = 'post-images-'.$post->id;
    $censored = $post->is_adult && ! auth()->user()?->show_adult_content;
    $r6Link = $r6MediaLink ?? null;
    // Kart/liste kopyası: Google Görseller görseli bu sayfaya değil yazının kendi sayfasına bağlasın (App\Support\ListeGorseli).
    $gorsel = fn ($url) => ($listeGorseli ?? false) ? \App\Support\ListeGorseli::url($url) : $url;
@endphp

@if (filled($post->video_path))
    <div class="medya video">
        @if ($censored)
            <div class="sansur post__censored" data-censored="post-{{ $post->id }}-upload">
                @if (! ($hideCover ?? false) && $post->coverImageUrl())<img class="sansur-arka" src="{{ $gorsel($post->coverImageUrl()) }}" alt="" aria-hidden="true" decoding="async">@endif
                <span>18+ içerik</span>
                <button type="button" class="gri" data-censored-toggle="post-{{ $post->id }}-upload"><x-redesign.icon name="eye" />Göster</button>
            </div>
        @endif
        @php($videoSound = ($post->sound_post_id ?? null) ? \App\Support\ReelSound::forPosts(collect([$post]))->get($post->id) : null)
        <video controls playsinline preload="{{ $censored ? 'none' : 'metadata' }}" @if ($censored) tabindex="-1" data-sansur-gizli @endif @if ($videoPoster) poster="{{ $gorsel($videoPoster) }}" @endif @if ($videoSound) data-ses="{{ $videoSound['url'] }}" @endif>
            <source src="{{ asset('storage/'.$post->video_path) }}" type="{{ str_ends_with(strtolower($post->video_path), '.webm') ? 'video/webm' : (str_ends_with(strtolower($post->video_path), '.mov') ? 'video/quicktime' : (str_ends_with(strtolower($post->video_path), '.mkv') ? 'video/x-matroska' : 'video/mp4')) }}">
            Tarayıcınız video oynatmayı desteklemiyor.
        </video>
    </div>
    @if ($videoSound)
        @once<script src="{{ asset('assets/redesign/video-sesi.js') }}?v={{ @filemtime(public_path('assets/redesign/video-sesi.js')) }}" defer></script>@endonce
    @endif
@endif

@if (filled($post->video_url))
    <div class="medya video post__media post__media-video is-media-loading" data-player-url="{{ $post->video_url }}" data-player-script="{{ asset('assets/libs/playerjs/playerjs.js') }}" @if ($videoPoster) data-player-poster="{{ $gorsel($videoPoster) }}" @endif>
        @if ($censored)
            <div class="sansur post__censored" data-censored="post-{{ $post->id }}-video">
                <span>18+ içerik</span>
                <button type="button" class="gri" data-censored-toggle="post-{{ $post->id }}-video"><x-redesign.icon name="eye" />Göster</button>
            </div>
        @endif
        <div class="post__media-player-slide"></div>
        <div class="post__media-loader" aria-hidden="true"><span class="loader"></span></div>
    </div>
@endif

@if ($mediaUrls->isNotEmpty())
    @once
        <style>
            /* Telefonda akış galerisi: kare yazının kenarıyla hizalı ve neredeyse tam genişlik, sağda sonraki kareden ince bir parça; oklar gizli (parmakla kaydırılır) */
            @media (max-width:700px){
                body .yazi .r6-gallery-shell .medya-k.galeri{scroll-snap-type:x mandatory;scroll-padding-inline:16px;gap:6px;--r6-feed-gallery-height:90cqw}
                body .yazi .r6-gallery-shell .medya-k.galeri:has(> .medya > img.r6-feed-portrait){--r6-feed-gallery-height:120cqw}
                body .yazi .r6-gallery-shell .medya-k.galeri > .medya{flex:0 0 calc(100% - 14px);scroll-snap-align:start}
            }
            @media (max-width:700px) and (pointer:coarse){
                body .yazi .r6-gallery-shell .r6-gallery-arrow{display:none}
            }
        </style>
    @endonce
    @if ($mediaUrls->count() > 1)
        <div class="r6-gallery-shell" data-r6-gallery-shell>
    @endif
    <div @class(['medya-k', 'galeri' => $mediaUrls->count() > 1]) @if ($mediaUrls->count() > 1) aria-label="Görsel galerisi" data-r6-gallery @endif>
        @if ($censored)
            <div class="sansur post__censored" data-censored="post-{{ $post->id }}-images">
                <img class="sansur-arka" src="{{ $gorsel($mediaUrls->first()) }}" alt="" aria-hidden="true" decoding="async">
                <span>18+ içerik</span>
                <button type="button" class="gri" data-censored-toggle="post-{{ $post->id }}-images"><x-redesign.icon name="eye" />Göster</button>
            </div>
        @endif
        @foreach ($mediaUrls as $mediaUrl)
            @if ($individualAdultUrls->contains($mediaUrl))
                @include('posts._adult-photo', ['url' => $mediaUrl, 'post' => $post, 'photoSlideNumber' => $mediaUrls->count() > 1 ? $loop->iteration.'/'.$mediaUrls->count() : null])
            @else
            <a class="medya" href="{{ $gorsel($mediaUrl) }}" data-post-image-group="{{ $mediaGroup }}" @unless ($censored) data-ografi-panorama-candidate="{{ $post->is_panorama ? 'explicit' : 'auto' }}" @endunless @if ($censored) tabindex="-1" aria-hidden="true" data-sansur-gizli @endif aria-label="{{ trim('Görseli büyüt: '.Str::limit((string) ($censored ? '' : $post->imageAltText($mediaUrl, $imageSeoDescriptions)), 90, '…'), ': ') }}{{ $mediaUrls->count() > 1 ? ' ('.$loop->iteration.'/'.$mediaUrls->count().')' : '' }}">
                <img src="{{ $gorsel($mediaUrl) }}" alt="{{ $censored ? '' : $post->imageAltText($mediaUrl, $imageSeoDescriptions) }}" class="post__media-image" decoding="async" loading="{{ $loop->first ? 'eager' : 'lazy' }}" @if ($loop->first && ! $censored && ! request()->attributes->get('ografi_lcp_image')) @php(request()->attributes->set('ografi_lcp_image', true)) fetchpriority="high" @endif draggable="false">
                @if ($mediaUrls->count() > 1)<span class="galeri-say">{{ $loop->iteration }}/{{ $mediaUrls->count() }}</span>@endif
            </a>
            @endif
        @endforeach
    </div>
    @if ($mediaUrls->count() > 1)
        @unless ($censored)
            <button type="button" class="r6-gallery-arrow r6-gallery-prev" data-r6-gallery-step="-1" aria-label="Önceki görsel" disabled><x-redesign.icon name="chevron-left" /></button>
            <button type="button" class="r6-gallery-arrow r6-gallery-next" data-r6-gallery-step="1" aria-label="Sonraki görsel"><x-redesign.icon name="chevron-right" /></button>
        @endunless
        </div>
    @endif
@endif

