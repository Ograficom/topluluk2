{{-- Akıştaki yazı kartı (dtf.ru'nun kartı): yazar satırı, başlık, özet, görsel, tepkiler, alt satır, son yorum. --}}
@php
    $r6HasMedia = $post->coverImageUrl() || count($post->galleryImageUrls()) > 0 || filled($post->video_url) || filled($post->video_path);
    $cardExcerpt = trim((string) $post->excerpt);
    $cardPreview = $cardExcerpt;
    $words = preg_split('/\s+/u', $cardExcerpt, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    // Ignore abbreviation, Roman numeral and decimal periods when finding sentence endings.
    $sentences = preg_split('/(?<=[.!?…])\s+/u', $cardExcerpt, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $preview = '';
    foreach ($sentences as $sentence) {
        $preview = trim($preview.' '.$sentence);
        if (preg_match('/(?:\b(?:Dr|Prof|Doç|Arş|Gör|Av|Sn|Hz|vb|vs|bkz|örn|yy|MÖ|MS)|\b[IVXLCDM]+|\b\p{L}|\b\d+)\.$/iu', $preview)) {
            continue;
        }
        $previewWords = preg_split('/\s+/u', $preview, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($previewWords) >= 12 && preg_match('/[.!?…]$/u', $preview)) {
            break;
        }
    }
    if ($preview !== '' && count(preg_split('/\s+/u', $preview, -1, PREG_SPLIT_NO_EMPTY) ?: []) <= 50) {
        $cardPreview = $preview;
    } elseif (count($words) > 50) {
        $cardPreview = implode(' ', array_slice($words, 0, 50)).'…';
    }
    $r6Long = $cardPreview !== $cardExcerpt || mb_strlen(strip_tags((string) $post->body)) > mb_strlen($cardExcerpt) + 280;
    // 18+ yazı, 18+ içeriği açmamış okura: görseli bulanık (posts._media), devamı kartın içinde açılmaz, yazı sayfasına gider.
    $r6Censored = $post->is_adult && ! auth()->user()?->show_adult_content;
    // PRO'ya özel yazı: PRO olmayan okur için kartın içinde açılmaz, yazı sayfasına gider.
    $r6ProKilitli = $post->proLockedFor(auth()->user());
@endphp
@once
    <style>
        /* Yazı kartı: dokunma efekti, basınca hemen (80 ms) tepki, tarayıcının tıklama gecikmesi yok */
        article.kart.yazi :is(.yavk,.ad a,.hap,.idug,h2 a,.devam,.tepki-ekle,.tepkiler button,.alt .adug,.yorum-on,.r6-okuma-suresi,.medya img,.menu-k a,.menu-k button){touch-action:manipulation;-webkit-tap-highlight-color:transparent}
        article.kart.yazi :is(.yavk,.hap,.idug,.devam,.tepki-ekle,.tepkiler button,.yorum-on,.r6-okuma-suresi,.ad a,h2 a){transition:transform .08s ease-out,filter .08s ease-out,opacity .08s ease-out,background-color .08s ease-out}
        article.kart.yazi .alt .adug > i{transition-duration:.08s}
        article.kart.yazi .yavk:active{transform:scale(.94)}
        article.kart.yazi :is(.ad a,h2 a,.r6-okuma-suresi):active{opacity:.6}
        article.kart.yazi .hap:active{transform:scale(.95);filter:brightness(.92)}
        article.kart.yazi .idug:active{transform:scale(.9);background:var(--chip)}
        article.kart.yazi .devam:active{opacity:.6;transform:scale(.98)}
        article.kart.yazi :is(.tepki-ekle,.tepkiler button):active{transform:scale(.9);filter:brightness(.94)}
        article.kart.yazi .alt .adug:active > i{transform:scale(.88)}
        article.kart.yazi .yorum-on:active{background:var(--chip)}
        article.kart.yazi .medya img{transition:filter .08s ease-out}
        article.kart.yazi .medya:active img{filter:brightness(.92)}
        article.kart.yazi .menu-k :is(a,button):active{background:var(--chip)}
        @media (prefers-reduced-motion:reduce){article.kart.yazi *:active,article.kart.yazi *:active > i{transform:none!important}}
    </style>
    <script>document.addEventListener('touchstart',function(){},{passive:true});</script>
@endonce
<article class="kart yazi" data-post-id="{{ $post->id }}">
    @include('posts._author', ['post' => $post])
    <h2><a href="{{ route('posts.show', $post) }}">{!! \App\Support\SpamWordMask::render($post->title) !!}</a>@if ($post->isProOnly())<span class="r6-pro-etiket" title="PRO üyelere özel">PRO</span>@endif</h2>
    @if (filled($cardPreview))
        <p class="ozet">{!! \App\Support\SpamWordMask::render($cardPreview) !!}</p>
    @endif
    @if ($post->quoted_post_id)
        @include('posts._quoted-post', ['source' => $post->visibleQuotedPost()])
    @endif
    @if ($post->has_poll && ! ($r6Censored ?? false))
        @include('posts._poll', ['post' => $post])
    @endif
    @if ($r6HasMedia)
        @include('posts._media', ['post' => $post, 'listeGorseli' => true])
    @endif
    @if ($r6Long && ($r6Censored || $r6ProKilitli))
        <a class="devam" href="{{ route('posts.show', $post) }}">Devamını oku<x-redesign.icon name="chevron-down" /></a>
    @elseif ($r6Long)
        <div class="r6-card-continuation" data-card-continuation hidden></div>
        <button type="button" class="devam r6-card-expand" data-card-expand data-post-url="{{ route('posts.show', $post) }}" aria-expanded="false"><span data-card-expand-label>Devamını oku</span><x-redesign.icon name="chevron-down" /></button>
        <p class="r6-card-expand-error" data-card-expand-error role="status" hidden>İçerik yüklenemedi. Tekrar deneyebilirsiniz.</p>
    @endif
    @include('posts._reactions', ['post' => $post])
    @include('posts._interactions', ['post' => $post])
    @if ($post->relationLoaded('comments') && $post->comments->isNotEmpty())
        @php($r6Latest = $post->comments->first())
        <a class="yorum-on" href="{{ route('posts.show', $post) }}#comment-{{ $r6Latest->id }}">
            <x-redesign.avatar :user="$r6Latest->user" :size="28" />
            {{-- dtf gibi yalnız fotoğraf ve yorum; ad ekran okuyucuya söylenir --}}
            <div class="g"><b class="sr">{{ $r6Latest->user?->displayName() ?? 'OgraFi kullanıcısı' }}</b><p>{!! \App\Support\SpamWordMask::render(trim(strip_tags($r6Latest->body)), 'comment') !!}</p></div>
        </a>
    @endif
</article>
