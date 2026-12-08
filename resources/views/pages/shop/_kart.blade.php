{{-- Ürün kartı. Değişkenler: $slug, $product. Rozetler ürünün kendi verisinden (indirim, az stok, tükendi, öne çıkan). --}}
@php
    $kartFiyat = \App\Support\ShopView::price($product);
    $kartEski = \App\Support\ShopView::oldPrice($product);
    $kartStok = \App\Support\ShopView::stock($product);
    $kartGorsel = \App\Support\ShopView::imageUrl($product);
    $kartSatilamaz = $kartFiyat === null || $kartStok === 0;
@endphp
<article @class(['shp-urun', 'tukendi' => $kartStok === 0])>
    <a @class(['shp-gorsel', 'kaplama' => \App\Support\ShopView::cover($product)]) href="{{ route('shop.product', ['slug' => $slug]) }}" tabindex="-1" aria-hidden="true">
        @if ($kartGorsel)
            <img src="{{ $kartGorsel }}" alt="" loading="lazy">
        @else
            <span class="shp-simge"><x-redesign.icon :name="$product['icon'] ?? 'shopping-bag'" /></span>
        @endif
        <span class="shp-rozetler">
            @foreach (\App\Support\ShopView::badges($product) as [$rozetSinif, $rozetMetin, $rozetSimge])
                <span class="shp-rozet {{ $rozetSinif }}">@if ($rozetSimge)<x-redesign.icon :name="$rozetSimge" />@endif{{ $rozetMetin }}</span>
            @endforeach
        </span>
    </a>
    <button type="button" class="shp-fav" data-shop-like="{{ $slug }}" aria-pressed="false" aria-label="{{ $product['name'] }} – favori"><x-redesign.icon name="heart" /></button>
    <div class="shp-urun-alt">
        <span class="shp-kat">{{ \App\Support\ShopView::categoryName($product) }}</span>
        <h3><a href="{{ route('shop.product', ['slug' => $slug]) }}">{{ $product['name'] }}</a></h3>
        <div class="shp-fiyat-sira">
            <span class="shp-fiyat">
                @if ($kartFiyat !== null)
                    <b>{{ \App\Support\ShopView::money($kartFiyat) }}</b>@if ($kartEski)<s>{{ \App\Support\ShopView::money($kartEski) }}</s>@endif
                @else
                    <span class="yok">Fiyat belirlenmedi</span>
                @endif
            </span>
            <button type="button" class="shp-sepet" data-shop-add-cart="{{ $slug }}" @disabled($kartSatilamaz)
                aria-label="{{ $kartStok === 0 ? $product['name'].' – tükendi' : $product['name'].' – sepete ekle' }}">@include('pages.shop._ikon', ['ad' => 'sepet'])</button>
        </div>
    </div>
</article>
