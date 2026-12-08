{{-- Shop sayfalarının ortak parçası: stil ve betik (public/assets/redesign/shop.css, shop.js), sepet betiğinin ürün listesi,
     simge kalıpları ve sepet / favoriler çekmecesi. Değişken: $shopProducts (ShopSetting::productsForDisplay()). --}}
@push('head')
<link rel="stylesheet" href="{{ asset('assets/redesign/shop.css') }}?v={{ @filemtime(public_path('assets/redesign/shop.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('assets/redesign/shop.js') }}?v={{ @filemtime(public_path('assets/redesign/shop.js')) }}" defer></script>
@endpush
<script type="application/json" id="shop-urunler">{!! json_encode(\App\Support\ShopView::productMap($shopProducts), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<template data-shop-ikon="eksi"><x-redesign.icon name="minus" /></template>
<template data-shop-ikon="arti"><x-redesign.icon name="plus" /></template>
<template data-shop-ikon="cop"><x-redesign.icon name="trash-2" /></template>
<template data-shop-ikon="kalp"><x-redesign.icon name="heart" /></template>
<template data-shop-ikon="sepet">@include('pages.shop._ikon', ['ad' => 'sepet'])</template>
<template data-shop-ikon="paket">@include('pages.shop._ikon', ['ad' => 'paket'])</template>

<dialog class="shp-cekmece" data-shop-drawer aria-label="Sepet ve favoriler">
    <div data-shop-panel="cart" hidden>
        <div class="shp-cekmece-bas"><h2>Sepetim <span data-shop-sepet-sayi></span></h2><button type="button" class="idug" data-shop-kapat aria-label="Kapat"><x-redesign.icon name="x" /></button></div>
    </div>
    <div data-shop-panel="favorites" hidden>
        <div class="shp-cekmece-bas"><h2>Favorilerim <span data-shop-favori-sayi></span></h2><button type="button" class="idug" data-shop-kapat aria-label="Kapat"><x-redesign.icon name="x" /></button></div>
    </div>
    <div class="shp-cekmece-ic">
        <div data-shop-panel="cart" hidden>
            <div class="shp-bos" data-shop-sepet-bos>@include('pages.shop._ikon', ['ad' => 'sepet'])<b>Sepetin boş</b><span>Beğendiğin ürünleri sepete ekleyebilirsin.</span></div>
            <div class="shp-satirlar" data-shop-sepet-liste></div>
        </div>
        <div data-shop-panel="favorites" hidden>
            <div class="shp-bos" data-shop-favori-bos><x-redesign.icon name="heart" /><b>Favori ürünün yok</b><span>Kalp simgesine dokunarak ekleyebilirsin.</span></div>
            <div class="shp-satirlar" data-shop-favori-liste></div>
        </div>
    </div>
    <div class="shp-cekmece-alt" data-shop-panel="cart" hidden>
        <div data-shop-sepet-alt class="shp-toplamlar">
            <div class="bilgi-s"><span>Ürünler</span><b data-shop-ara-toplam></b></div>
            <div class="bilgi-s indirim" data-shop-indirim-satir hidden><span>İndirim</span><b data-shop-indirim></b></div>
            <div class="bilgi-s toplam"><span>Toplam</span><b data-shop-toplam></b></div>
            <a class="mavi b tam" href="{{ route('shop.checkout') }}">Ödemeye geç<x-redesign.icon name="arrow-right" /></a>
        </div>
        <button type="button" class="gri b tam" data-shop-kapat>Alışverişe devam et</button>
        <p class="shp-not">Sepetin bu tarayıcıda saklanır.</p>
    </div>
    <div class="shp-cekmece-alt" data-shop-panel="favorites" hidden>
        <button type="button" class="gri b tam" data-shop-kapat>Alışverişe devam et</button>
        <p class="shp-not">Favoriler bu tarayıcıda saklanır.</p>
    </div>
</dialog>
