{{-- Yazı sonu: "Yazarı destekle" (yazarın Ayarlar > Blog'da verdiği https bağlantısı) ve "Çevrimdışı kaydet" (sw.js okuma
     önbelleği; yalnız herkese açık yazılarda). Değişken: $post --}}
@php
    $r6DestekUrl = $post->user && ! $post->user->trashed() ? $post->user->supportUrl() : null;
    $r6Cevrimdisi = $post->audience === 'public' && ! $post->is_adult && ! $post->isProOnly() && ! $post->advertisement_id;
@endphp
@if ($r6DestekUrl || $r6Cevrimdisi)
    <div class="r6-yazi-son">
        @if ($r6DestekUrl)
            <a class="r6-destek" href="{{ $r6DestekUrl }}" target="_blank" rel="nofollow noopener noreferrer ugc">
                <x-redesign.icon name="heart" /><span>Yazarı destekle</span>
            </a>
        @endif
        @if ($r6Cevrimdisi)
            <button type="button" class="r6-cevrimdisi" data-r6-cevrimdisi="{{ route('posts.show', $post) }}" data-baslik="{{ \Illuminate\Support\Str::limit($post->title, 120) }}" hidden>
                <x-redesign.icon name="save" /><span data-r6-cevrimdisi-yazi>Çevrimdışı kaydet</span>
            </button>
        @endif
    </div>
@endif
