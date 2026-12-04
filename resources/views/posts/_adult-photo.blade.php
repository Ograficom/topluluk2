@php($photoCensorKey = 'post-'.$post->id.'-photo-'.substr(sha1($url), 0, 12))
<div class="r6-adult-photo medya" style="position:relative;min-width:0;overflow:hidden;border-radius:12px">
    <img src="{{ $url }}" alt="{{ $post->title }}" loading="lazy" decoding="async" style="display:block;object-fit:contain" data-sansur-gizli aria-hidden="true">
    @if (filled($photoSlideNumber ?? null))
        <span class="galeri-say" style="z-index:4;pointer-events:none">{{ $photoSlideNumber }}</span>
    @endif
    <div class="sansur post__censored" data-censored="{{ $photoCensorKey }}">
        <img class="sansur-arka" src="{{ $url }}" alt="" aria-hidden="true" decoding="async">
        <span>18+ fotoğraf</span>
        <button type="button" class="gri" data-censored-toggle="{{ $photoCensorKey }}"><x-redesign.icon name="eye" />Göster</button>
    </div>
</div>
