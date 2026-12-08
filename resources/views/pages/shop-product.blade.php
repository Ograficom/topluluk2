@extends('layouts.app')

{{-- Ürün sayfası, sitenin geniş düzeninde (r6-duzen genis: menü ve 1010 px içerik, sağ sütun yok; Pro sayfası da böyle).
     Bilgisayarda (Enes, 2026-12-08: "Ürün ayrıntı sayfası pc bendeki gibi durmasın ... kafana göre değiştirebilirsin"):
     fotoğrafların hepsi solda ızgarada (büyütmek için tıklanır), satın alma kutusu sağda ve kaydırırken yerinde kalır, açıklama
     ve özellikler fotoğrafların altında. Telefonda aynı işaretleme kaydırmalı galeri olur (public/assets/redesign/shop.css). --}}
@section('r6', '1')
@section('r6-duzen', 'genis')
@section('r6-fab-yok', '1')
@section('r6-shop-alt-menu', '1')
@section('title', $product['name'])
@section('description', \Illuminate\Support\Str::limit(strip_tags($product['short_description'] ?? $product['description'] ?? ''), 155))
@section('canonical', route('shop.product', ['slug' => $slug]))
@section('robots', 'noindex,follow')

@php
    $shopProducts = \App\Models\ShopSetting::productsForDisplay();
    $productPhotos = array_values(array_filter(array_map(
        fn (string $path) => \App\Models\ShopSetting::imageUrl($path, 'products'),
        \App\Models\ShopSetting::productImagePaths($product),
    )));
    $price = \App\Support\ShopView::price($product);
    $oldPrice = \App\Support\ShopView::oldPrice($product);
    $stock = \App\Support\ShopView::stock($product);
    $buyable = $price !== null && $stock !== 0;
    [$paragraphs, $specs] = \App\Support\ShopView::splitDescription((string) ($product['description'] ?? ''));
    $legal = \App\Support\ShopOrders::legal();
@endphp

@section('content')
<div class="shp shp-genis" data-shop data-shop-kullanici="{{ auth()->id() ?? 'guest' }}">
    <div class="shp-k shp-ust-kap">@include('pages.shop._ust')</div>
    <section class="shp-k shp-ust-alt shp-urun-sayfa" aria-labelledby="product-title">
        <nav class="shp-yol" aria-label="Mağaza yolu">
            <a href="{{ route('shop') }}">Shop</a><x-redesign.icon name="chevron-right" />
            <a href="{{ route('shop', ['kategori' => $product['category']]) }}">{{ $category[0] }}</a><x-redesign.icon name="chevron-right" />
            <span aria-current="page">{{ $product['name'] }}</span>
        </nav>
        <div class="shp-urun-ana">
            <div @class(['shp-galeri', 'sigdir' => ! \App\Support\ShopView::cover($product)]) data-product-gallery @if (count($productPhotos) > 1) data-multiple @endif>
                @if (count($productPhotos))
                    <div class="shp-galeri-ana">
                        <div class="shp-galeri-serit" data-gallery-viewport tabindex="0" role="region" aria-label="Ürün fotoğrafları">
                            @foreach ($productPhotos as $photo)
                                <a href="{{ $photo }}" data-fancybox="shop-product-{{ $slug }}" data-thumb="{{ $photo }}" aria-label="{{ $loop->iteration }}. fotoğrafı büyüt">
                                    <img src="{{ $photo }}" alt="{{ $product['name'] }} – {{ $loop->iteration }}. fotoğraf" draggable="false" @unless ($loop->first) loading="lazy" @endunless>
                                </a>
                            @endforeach
                        </div>
                        @if (count($productPhotos) > 1)
                            <span class="shp-galeri-sayac" data-gallery-sayac aria-hidden="true">1 / {{ count($productPhotos) }}</span>
                            <button type="button" class="shp-galeri-ok sol" data-gallery-onceki aria-label="Önceki fotoğraf"><x-redesign.icon name="chevron-left" /></button>
                            <button type="button" class="shp-galeri-ok sag" data-gallery-sonraki aria-label="Sonraki fotoğraf"><x-redesign.icon name="chevron-right" /></button>
                        @endif
                        <span class="shp-galeri-buyut" aria-hidden="true"><x-redesign.icon name="search" /></span>
                    </div>
                    @if (count($productPhotos) > 1)
                        <div class="shp-galeri-kucuk" aria-label="Fotoğraf seç">
                            @foreach ($productPhotos as $photo)
                                <button type="button" data-gallery-dot="{{ $loop->index }}" aria-label="{{ $loop->iteration }}. fotoğraf" aria-current="{{ $loop->first ? 'true' : 'false' }}"><img src="{{ $photo }}" alt="" loading="lazy"></button>
                            @endforeach
                        </div>
                    @endif
                @else
                    <div class="shp-galeri-ana tek-simge"><x-redesign.icon :name="$product['icon'] ?? 'shopping-bag'" /></div>
                @endif
            </div>
            <div class="shp-bilgi">
                <a class="cip-d mavi-c" href="{{ route('shop', ['kategori' => $product['category']]) }}">{{ $category[0] }}</a>
                <h1 id="product-title">{{ $product['name'] }}</h1>
                @if (filled($product['short_description'] ?? null))
                    <p class="shp-kisa">{{ $product['short_description'] }}</p>
                @endif
                <div class="shp-fiyat-b">
                    @if ($price !== null)
                        <b>{{ \App\Support\ShopView::money($price) }}</b>
                        @if ($oldPrice)<s>{{ \App\Support\ShopView::money($oldPrice) }}</s><span class="cip-d mavi-c">%{{ \App\Support\ShopCatalogFilter::discount($product) }} indirim</span>@endif
                        <small>KDV dahil</small>
                    @else
                        <small>Fiyat belirlenmedi</small>
                    @endif
                </div>
                <div class="shp-stok">
                    @if ($stock === 0)
                        <span class="cip-d kirmizi"><x-redesign.icon name="circle-x" />Tükendi</span>
                    @elseif ($stock !== null && $stock <= 5)
                        <span class="cip-d sari"><x-redesign.icon name="clock" />Son {{ $stock }} ürün</span>
                    @elseif ($stock !== null)
                        <span class="cip-d yesil"><x-redesign.icon name="check" />Stokta, {{ number_format($stock, 0, ',', '.') }} adet</span>
                    @endif
                </div>
                <div class="shp-satin">
                    @if ($buyable)
                        <div class="shp-satin-adet">
                            <span id="urun-adet-etiket">Adet</span>
                            <div class="shp-adet b" data-adet-secici data-deger="1" data-max="{{ min(\App\Support\ShopOrders::MAX_QUANTITY, $stock ?? \App\Support\ShopOrders::MAX_QUANTITY) }}" id="urun-adet" role="group" aria-labelledby="urun-adet-etiket">
                                <button type="button" data-adet-adim="-1" aria-label="Azalt" disabled><x-redesign.icon name="minus" /></button>
                                <output aria-live="polite">1</output>
                                <button type="button" data-adet-adim="1" aria-label="Artır" @disabled(($stock ?? 99) <= 1)><x-redesign.icon name="plus" /></button>
                            </div>
                        </div>
                    @endif
                    <button type="button" class="mavi b tam" data-shop-add-cart="{{ $slug }}" data-shop-adet-kaynak="#urun-adet" @disabled(! $buyable)>
                        @include('pages.shop._ikon', ['ad' => 'sepet']){{ $stock === 0 ? 'Tükendi' : ($price === null ? 'Fiyat belirlenmedi' : 'Sepete ekle') }}
                    </button>
                    <p class="shp-sepette" data-shop-sepette="{{ $slug }}" hidden><x-redesign.icon name="check" />Bu ürün sepetinde,<button type="button" data-shop-tool="cart" aria-haspopup="dialog">sepeti aç</button></p>
                    <div class="shp-satin-alt">
                        <button type="button" class="gri b shp-fav-b" data-shop-like="{{ $slug }}" aria-pressed="false"><x-redesign.icon name="heart" /><span class="ekle">Favorilere ekle</span><span class="var">Favorilerinde</span></button>
                        <a class="gri b" href="{{ route('contacts', ['subject' => 'Shop: '.$product['name']]) }}"><x-redesign.icon name="mail" />Bilgi al</a>
                    </div>
                </div>
                <ul class="shp-guven">
                    <li><x-redesign.icon name="landmark" /><span>Havale ya da EFT ile ödeme</span></li>
                    <li>@include('pages.shop._ikon', ['ad' => 'kargo'])<span>Kargoya verilince bildirim gelir, <a href="{{ route('contacts', ['subject' => 'Shop kargo bilgileri']) }}">Kargo bilgileri</a></span></li>
                    <li><x-redesign.icon name="refresh-cw" /><span>14 gün içinde cayma hakkı, <a href="{{ $legal['returns_url'] ?: route('contacts', ['subject' => 'Shop iade bilgileri']) }}">İade bilgileri</a></span></li>
                </ul>
            </div>
            @if ($paragraphs || $specs)
                <div class="shp-urun-metin">
                    @if ($paragraphs)
                        <div>
                            <h2 id="product-description">Ürün hakkında</h2>
                            @foreach ($paragraphs as $paragraph)<p class="shp-metin">{{ $paragraph }}</p>@endforeach
                        </div>
                    @endif
                    @if ($specs)
                        <div>
                            <h2 @unless ($paragraphs) id="product-description" @endunless>Ürün özellikleri</h2>
                            <div class="shp-ozellik">
                                @foreach ($specs as $key => $value)
                                    <div class="bilgi-s"><span>{{ $key }}</span><b>{{ $value }}</b></div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="shp-k" aria-labelledby="related-products">
            <div class="shp-bolum-bas"><h2 id="related-products">Benzer ürünler</h2><a href="{{ route('shop', ['kategori' => $product['category']]) }}">Tümü</a></div>
            <div class="shp-izgara dort" style="margin-top:14px">
                @foreach ($related as $relatedSlug => $relatedProduct)
                    @include('pages.shop._kart', ['slug' => $relatedSlug, 'product' => $relatedProduct])
                @endforeach
            </div>
        </section>
    @endif

    @include('pages.shop._ortak', ['shopProducts' => $shopProducts])
</div>

<script>
(() => {
    const gallery = document.querySelector('[data-product-gallery]');
    if (!gallery || !gallery.hasAttribute('data-multiple')) return;
    const viewport = gallery.querySelector('[data-gallery-viewport]');
    const dots = Array.from(gallery.querySelectorAll('[data-gallery-dot]'));
    const counter = gallery.querySelector('[data-gallery-sayac]');
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    let active = 0, gesture = null, suppressClick = false, frame = 0;
    const clamp = n => Math.max(0, Math.min(dots.length - 1, n));
    const sync = () => {
        frame = 0;
        if (!viewport.clientWidth) return;
        active = clamp(Math.round(viewport.scrollLeft / viewport.clientWidth));
        dots.forEach((dot, i) => dot.setAttribute('aria-current', String(i === active)));
        if (counter) counter.textContent = (active + 1) + ' / ' + dots.length;
    };
    const go = (index, immediate = false) => {
        viewport.scrollTo({left:clamp(index) * viewport.clientWidth, behavior:immediate || reducedMotion.matches ? 'instant' : 'smooth'});
    };
    dots.forEach((dot, index) => dot.addEventListener('click', () => go(index)));
    gallery.querySelector('[data-gallery-onceki]')?.addEventListener('click', () => go(active - 1));
    gallery.querySelector('[data-gallery-sonraki]')?.addEventListener('click', () => go(active + 1));
    viewport.addEventListener('scroll', () => { if (!frame) frame = requestAnimationFrame(sync); }, {passive:true});
    viewport.addEventListener('keydown', event => {
        if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
        if (!['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return;
        event.preventDefault();
        go(event.key === 'Home' ? 0 : event.key === 'End' ? dots.length - 1 : active + (event.key === 'ArrowRight' ? 1 : -1));
    });
    viewport.addEventListener('pointerdown', event => {
        suppressClick = false;
        if (event.pointerType !== 'mouse' || !event.isPrimary || event.button !== 0) return;
        gesture = {id:event.pointerId, x:event.clientX, left:viewport.scrollLeft, index:clamp(Math.round(viewport.scrollLeft / viewport.clientWidth)), dragging:false};
    });
    viewport.addEventListener('pointermove', event => {
        if (!gesture || event.pointerId !== gesture.id) return;
        if (!(event.buttons & 1)) { finish(event, true); return; }
        const dx = event.clientX - gesture.x;
        if (!gesture.dragging && Math.abs(dx) < 6) return;
        if (!gesture.dragging) { gesture.dragging = true; viewport.setPointerCapture(event.pointerId); }
        event.preventDefault();
        viewport.scrollLeft = gesture.left - dx;
    });
    function finish(event, cancelled = false) {
        if (!gesture || event.pointerId !== gesture.id) return;
        const state = gesture;
        gesture = null;
        if (!state.dragging) return;
        suppressClick = true;
        const dx = event.clientX - state.x;
        const nearest = clamp(Math.round(viewport.scrollLeft / viewport.clientWidth));
        const threshold = Math.min(60, viewport.clientWidth * .17);
        const target = !cancelled && Math.abs(dx) > threshold ? clamp(state.index + (dx < 0 ? 1 : -1)) : nearest;
        if (viewport.hasPointerCapture(event.pointerId)) viewport.releasePointerCapture(event.pointerId);
        go(target);
    }
    viewport.addEventListener('pointerup', finish);
    viewport.addEventListener('pointercancel', event => finish(event, true));
    viewport.addEventListener('lostpointercapture', event => finish(event, true));
    viewport.addEventListener('pointerleave', event => { if (gesture && !gesture.dragging) finish(event, true); });
    viewport.addEventListener('click', event => {
        if (!suppressClick || event.detail === 0) return;
        suppressClick = false;
        event.preventDefault();
        event.stopImmediatePropagation();
    }, true);
    viewport.addEventListener('dragstart', event => event.preventDefault());
    if ('ResizeObserver' in window) {
        let width = viewport.clientWidth;
        new ResizeObserver(() => { if (width === viewport.clientWidth) return; width = viewport.clientWidth; go(active, true); }).observe(viewport);
    }
    sync();
})();
</script>
@endsection
