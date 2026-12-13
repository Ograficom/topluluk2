{{-- Yazı sonu: "Yazarı destekle" (yazarın Ayarlar > Blog'da verdiği https bağlantısı). "Çevrimdışı kaydet" yazı menüsünde
     (redesign/posts/_post-menu-items). Değişken: $post --}}
@php
    $r6DestekUrl = $post->user && ! $post->user->trashed() ? $post->user->supportUrl() : null;
@endphp
@if ($r6DestekUrl)
    <div class="r6-yazi-son">
        @if ($r6DestekUrl)
            <a class="r6-destek" href="{{ $r6DestekUrl }}" target="_blank" rel="nofollow noopener noreferrer ugc">
                <x-redesign.icon name="heart" /><span>Yazarı destekle</span>
            </a>
        @endif
    </div>
@endif
