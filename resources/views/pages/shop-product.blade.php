@extends('layouts.app')

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', $product['name'].' | Shop')
@section('description', $product['description'])
@section('canonical', route('shop.product', ['slug' => $slug]))
@section('robots', 'noindex,follow')

@push('head')
<style>
    .og-product { --op-card:var(--card,#fff); --op-ink:var(--ink,#17191c); --op-muted:var(--muted,#61666c); --op-chip:var(--chip,#f2f3f5); --op-line:var(--line,#e5e7eb); --op-accent:var(--accent,#0b5dd7); color:var(--op-ink); display:grid; gap:0; min-width:0; background:var(--op-card); border-radius:var(--r-card,24px); font-size:15px; line-height:1.5 }
    .og-product * { box-sizing:border-box }
    .og-product a { color:inherit; text-decoration:none }
    .og-product a:focus-visible { outline:2px solid var(--op-accent); outline-offset:3px }
    .og-product h1,.og-product h2,.og-product h3,.og-product p { margin:0 }
    .og-product .op-panel { background:transparent; border-radius:0; padding:18px; min-width:0 }
    .og-product .op-panel + .op-panel { padding-top:0 }
    .og-product .op-breadcrumb { display:flex; align-items:center; flex-wrap:wrap; gap:6px; font-size:13px; color:var(--op-muted); margin-bottom:16px }
    .og-product .op-breadcrumb svg { width:14px; height:14px }
    .og-product .op-breadcrumb a:hover { color:var(--op-accent) }
    .og-product .op-main { display:grid; grid-template-columns:minmax(0,1.4fr) minmax(0,1fr); gap:16px; align-items:start }
    .og-product .op-image { position:relative; display:grid; place-items:center; width:100%; min-width:0; aspect-ratio:1/1; overflow:hidden; border-radius:14px; background:var(--op-chip); color:var(--op-muted) }
    .og-product .op-image img { position:absolute; inset:0; display:block; width:100%; height:100%; max-width:100%; max-height:100%; padding:8px; object-fit:contain; object-position:center; border-radius:inherit }
    .og-product .op-main .op-image.op-product-photo { display:block; aspect-ratio:auto; max-height:none; background:transparent; border-radius:12px; overflow:hidden }
    .og-product .op-main .op-product-photo img { position:static; inset:auto; display:block; width:100%; height:auto; max-height:520px; padding:0; margin:0; object-fit:contain; object-position:center; border-radius:inherit }
    @media(max-width:700px) { .og-product .op-main .op-product-photo img { max-height:440px } }
    .og-product .op-image svg { width:36%; height:auto; max-width:100px; stroke-width:1.2 }
    .og-product .op-gallery { min-width:0 }
    .og-product .op-gallery-main { cursor:zoom-in }
    .og-product .op-photo-zoom { position:absolute; right:8px; bottom:8px; display:grid; place-items:center; width:30px; height:30px; border-radius:50%; background:var(--op-card); color:var(--op-ink); border:1px solid var(--op-line); pointer-events:none }
    .og-product .op-photo-zoom svg { width:16px; height:16px; stroke-width:1.8 }
    .og-product .op-gallery-viewport { display:flex; align-items:center; width:100%; min-width:0; overflow-x:auto; overflow-y:hidden; scroll-snap-type:x mandatory; scrollbar-width:none; overscroll-behavior-x:contain; border-radius:12px }
    .og-product .op-gallery-viewport::-webkit-scrollbar { display:none }
    .og-product .op-gallery-viewport > .op-product-photo { flex:0 0 100%; min-width:0; scroll-snap-align:start; scroll-snap-stop:always; user-select:none; -webkit-user-select:none }
    .og-product .op-gallery-viewport img { -webkit-user-drag:none }
    .og-product .op-gallery[data-multiple] .op-gallery-main { cursor:grab }
    .og-product .op-gallery-viewport.is-dragging { scroll-snap-type:none; cursor:grabbing }
    .og-product .op-gallery-viewport.is-dragging .op-gallery-main { cursor:grabbing }
    .og-product .op-gallery-main .op-photo-zoom { pointer-events:auto; cursor:zoom-in }
    .og-product .op-gallery-dots { display:flex; align-items:center; justify-content:center; flex-wrap:wrap; gap:0; margin-top:6px }
    .og-product .op-gallery-dot { display:grid; place-items:center; width:24px; height:24px; padding:0; border:0; background:transparent; color:var(--op-muted); cursor:pointer }
    .og-product .op-gallery-dot::before { content:""; width:7px; height:7px; border-radius:50%; background:currentColor; opacity:.35; transition:width .18s,opacity .18s }
    .og-product .op-gallery-dot[aria-current=true] { color:var(--op-ink) }
    .og-product .op-gallery-dot[aria-current=true]::before { width:15px; opacity:1; border-radius:6px }
    .og-product :is(.op-gallery-dot,.op-gallery-viewport):focus-visible { outline:2px solid var(--op-accent); outline-offset:2px }
    @media(prefers-reduced-motion:reduce) { .og-product .op-gallery-dot::before { transition:none } }
    .og-product .op-image-note { font-size:12px; color:var(--op-muted); text-align:center; margin-top:7px }
    .og-product .op-info { display:grid; gap:5px; min-width:0; align-content:start }
    .og-product .op-category { font-size:13px; line-height:1.35; color:var(--op-muted) }
    .og-product h1 { font-size:24px; font-weight:700; line-height:1.25; overflow-wrap:anywhere }
    .og-product h2 { font-size:18px; font-weight:650; line-height:1.3 }
    .og-product .op-short-description { font-size:13px; line-height:1.5; color:var(--op-muted); overflow-wrap:anywhere; margin:1px 0 3px }
    .og-product .op-status { font-size:13px; line-height:1.35; color:var(--op-muted); display:inline-flex; align-items:center; gap:5px }
    .og-product .op-status svg { width:17px; height:17px }
    .og-product .op-price { border-top:1px solid var(--op-line); padding-top:8px; font-size:17px; font-weight:600; line-height:1.35 }
    .og-product .op-actions { display:grid; grid-template-columns:minmax(0,1fr) 42px; gap:6px }
    .og-product .op-action { display:flex; justify-content:center; align-items:center; gap:8px; min-height:42px; padding:8px 12px; text-align:center; border-radius:11px; background:var(--op-chip); font-weight:500 }
    .og-product .op-action svg { width:19px; height:19px }
    .og-product button.op-action { border:0; cursor:pointer; font:inherit; font-size:14px; font-weight:500; color:var(--op-ink) }
    .og-product .op-action.op-cart { background:var(--op-accent); color:#fff }
    .og-product .op-action.op-contact { grid-column:1/-1; font-size:13px; min-height:36px }
    .og-product .op-action.op-favorite { padding:0 }
    .og-product .op-action.op-favorite[aria-pressed=true] { color:#e34b62 }
    .og-product .op-action.op-favorite[aria-pressed=true] svg { fill:currentColor }
    .og-product .op-action:focus-visible { outline:2px solid var(--op-accent); outline-offset:2px }
    .og-product .op-action:hover { filter:brightness(.97) }
    .og-product .op-note { color:var(--op-muted); font-size:13px; line-height:1.4 }
    .og-product .op-description { margin-top:10px; white-space:pre-line; overflow-wrap:anywhere }
    .og-product .op-data { margin:14px 0 0; font-size:14px }
    .og-product .op-data div { display:flex; justify-content:space-between; gap:12px; padding:10px 0; border-top:1px solid var(--op-line) }
    .og-product .op-data dt { color:var(--op-muted) }
    .og-product .op-data dd { margin:0; text-align:right }
    .og-product .op-support { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; padding:12px 0 15px; border-bottom:1px solid var(--op-line) }
    .og-product .op-support a { display:flex; align-items:center; gap:9px; min-width:0 }
    .og-product .op-support .op-support-icon { flex:0 0 34px; width:34px; height:34px; display:grid; place-items:center; background:var(--op-chip); color:var(--op-ink); border-radius:11px; transition:background .18s,color .18s }
    .og-product .op-support .op-support-icon svg { width:17px; height:17px; flex:none; fill:none; stroke:currentColor; stroke-width:1.65; stroke-linecap:round; stroke-linejoin:round }
    .og-product .op-support .op-support-text { min-width:0; display:grid; gap:2px }
    .og-product .op-support strong { font-size:13px; font-weight:600; line-height:1.3 }
    .og-product .op-support .op-support-description { font-size:11px; line-height:1.4; color:var(--op-muted); overflow-wrap:anywhere }
    @media (hover:hover) { .og-product .op-support a:hover strong { color:var(--op-accent) } .og-product .op-support a:hover .op-support-icon { color:var(--op-accent) } }
    .og-product .op-related { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin-top:14px }
    .og-product .op-related a { display:grid; gap:8px; min-width:0; border:1px solid var(--op-line); border-radius:14px; padding:8px }
    .og-product .op-related a:hover { border-color:var(--op-accent) }
    .og-product .op-related .op-image { border-radius:9px }
    .og-product .op-related .op-image img { padding:4px }
    .og-product .op-related h3 { font-size:14px; font-weight:600; overflow-wrap:anywhere }
    @media (max-width:700px) {
        .og-product { margin:8px 8px 0; border-radius:18px; grid-template-columns:minmax(0,1fr); font-size:14px }
        .og-product .op-panel { padding:12px; min-width:0 }
        .og-product .op-panel + .op-panel { padding-top:0 }
        .og-product .op-breadcrumb { gap:4px; margin-bottom:10px; font-size:12px; line-height:1.4 }
        .og-product .op-breadcrumb a { padding-block:4px }
        .og-product .op-breadcrumb span { overflow-wrap:anywhere; min-width:0 }
        .og-product .op-breadcrumb svg { width:12px; height:12px }
        .og-product .op-main { gap:12px; grid-template-columns:minmax(0,1fr) }
        .og-product .op-main > div { min-width:0 }
        .og-product .op-image { aspect-ratio:4/3; max-height:280px; border-radius:12px }
        .og-product .op-image svg { max-width:86px }
        .og-product .op-image-note { font-size:11px; margin-top:4px }
        .og-product .op-info { gap:5px }
        .og-product h1 { font-size:22px; line-height:1.25 }
        .og-product h2 { font-size:17px }
        .og-product .op-category,.og-product .op-status,.og-product .op-note { font-size:12px }
        .og-product .op-price { padding-top:7px; font-size:16px }
        .og-product .op-actions { gap:6px; grid-template-columns:minmax(0,1fr) 44px }
        .og-product .op-action { min-height:44px; padding:8px 10px; font-size:13px; border-radius:10px }
        .og-product .op-action svg { width:17px; height:17px; flex:none }
        .og-product .op-description { margin-top:7px; line-height:1.5; overflow-wrap:anywhere }
        .og-product .op-data { margin-top:10px; font-size:13px }
        .og-product .op-data div { padding:8px 0; gap:8px }
        .og-product .op-data dd { min-width:0; overflow-wrap:anywhere }
        .og-product .op-support { grid-template-columns:repeat(3,minmax(0,1fr)); gap:5px; padding:4px 0 12px }
        .og-product .op-support a { flex-direction:column; align-items:center; gap:5px; text-align:center; padding:4px 1px; min-height:44px }
        .og-product .op-support .op-support-icon { flex:0 0 32px; width:32px; height:32px; border-radius:9px }
        .og-product .op-support .op-support-icon svg { width:17px; height:17px }
        .og-product .op-support strong { font-size:12px; overflow-wrap:anywhere }
        .og-product .op-support .op-support-description { font-size:10px; line-height:1.3 }
        .og-product .op-related { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; margin-top:10px }
        .og-product .op-related a { gap:5px; padding:6px; border-radius:11px }
        .og-product .op-related .op-image { aspect-ratio:1/1; border-radius:7px }
        .og-product .op-related .op-image svg { max-width:62px }
        .og-product .op-related h3 { font-size:13px; line-height:1.35 }
        .og-product .op-related .op-note { font-size:11px }
    }
    @media (max-width:350px) {
        .og-product { margin-inline:5px }
        .og-product .op-panel { padding-inline:9px }
        .og-product h1 { font-size:20px }
    }
</style>
@endpush

@section('content')
<div class="og-product">
    <section class="op-panel" aria-labelledby="product-title">
        <nav class="op-breadcrumb" aria-label="Mağaza yolu">
            <a href="{{ route('shop') }}">Shop</a><x-redesign.icon name="chevron-right" />
            <a href="{{ route('shop', ['kategori' => $product['category']]) }}">{{ $category[0] }}</a><x-redesign.icon name="chevron-right" />
            <span aria-current="page">{{ $product['name'] }}</span>
        </nav>
        <div class="op-main">
            <div>
                @php
                    $productPhotos = array_map(
                        fn (string $path) => \App\Models\ShopSetting::imageUrl($path, 'products'),
                        \App\Models\ShopSetting::productImagePaths($product),
                    );
                @endphp
                @if (count($productPhotos))
                    <div class="op-gallery" data-product-gallery @if(count($productPhotos) > 1) data-multiple @endif>
                        <div class="op-gallery-viewport" data-gallery-viewport tabindex="0" role="region" aria-label="Ürün fotoğrafları">
                            @foreach ($productPhotos as $photo)
                                <a class="op-image op-product-photo op-gallery-main" href="{{ $photo }}" data-fancybox="shop-product-{{ $slug }}" data-thumb="{{ $photo }}" aria-label="{{ $loop->iteration }}. ürün fotoğrafını büyüt" draggable="false">
                                    <img src="{{ $photo }}" alt="{{ $product['name'] }} – {{ $loop->iteration }}. fotoğraf" draggable="false" @unless($loop->first) loading="lazy" @endunless>
                                    <span class="op-photo-zoom" aria-hidden="true"><x-redesign.icon name="search" /></span>
                                </a>
                            @endforeach
                        </div>
                        @if (count($productPhotos) > 1)
                            <div class="op-gallery-dots" aria-label="Fotoğraf seç">
                                @foreach ($productPhotos as $photo)
                                    <button type="button" class="op-gallery-dot" data-gallery-dot="{{ $loop->index }}" aria-label="{{ $loop->iteration }}. fotoğraf" aria-current="{{ $loop->first ? 'true' : 'false' }}"></button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    <div class="op-image"><x-redesign.icon :name="$product['icon']" /></div>
                    <p class="op-image-note">Temsili ürün görseli</p>
                @endif
            </div>
            <div class="op-info">
                <span class="op-category">{{ $category[0] }}</span>
                <h1 id="product-title">{{ $product['name'] }}</h1>
                @php
                    $shortDescription = $product['short_description'] ?? null;
                    $stock = $product['stock'] ?? null;
                @endphp
                @if (filled($shortDescription))
                    <p class="op-short-description">{{ $shortDescription }}</p>
                @endif
                <span class="op-status"><x-redesign.icon name="shopping-bag" />Stok: {{ is_numeric($stock) && (int) $stock >= 0 ? number_format((int) $stock, 0, ',', '.').' adet' : 'Belirtilmedi' }}</span>
                <p class="op-price">@if (isset($product['price']))@if($discount = \App\Support\ShopCatalogFilter::discount($product))<s style="font-size:13px;font-weight:400;color:var(--op-muted)">{{ number_format((float) $product['old_price'], 2, ',', '.') }} ₺</s> @endif{{ number_format((float) $product['price'], 2, ',', '.') }} ₺ @if($discount)<span style="font-size:12px;color:var(--op-accent)">%{{ $discount }} indirim</span>@endif @else Fiyat henüz belirlenmedi @endif</p>
                <div class="op-actions" data-product-actions data-product-slug="{{ $slug }}">
                    <button type="button" class="op-action op-cart" data-product-cart><x-redesign.icon name="shopping-bag" /><span data-product-cart-label>Sepete ekle</span></button>
                    <button type="button" class="op-action op-favorite" data-product-favorite aria-pressed="false" aria-label="Favorilere ekle"><x-redesign.icon name="heart" /></button>
                    <a class="op-action op-contact" href="{{ route('contacts', ['subject' => 'Shop: '.$product['name']]) }}"><x-redesign.icon name="mail" />Ürün hakkında bilgi al</a>
                </div>
                <p class="op-note" data-product-action-feedback role="status" hidden></p>
                <p class="op-note">Satış henüz başlamadı.</p>
            </div>
        </div>
    </section>

    <section class="op-panel" aria-labelledby="product-description">
        <h2 id="product-description">Ürün hakkında</h2>
        <p class="op-description">{{ $product['description'] }}</p>
        <dl class="op-data">
            <div><dt>Kategori</dt><dd>{{ $category[0] }}</dd></div>
            <div><dt>Satış durumu</dt><dd>Yakında</dd></div>
        </dl>
    </section>

    <section class="op-panel" aria-label="Mağaza desteği">
        <div class="op-support">
            <a href="{{ route('contacts', ['subject' => 'Shop kargo bilgileri']) }}">
                <span class="op-support-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 5h12v12H3zM15 9h4l3 4v4h-7"/><path d="M19 9v4h3"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg></span>
                <span class="op-support-text"><strong>Kargo bilgileri</strong><span class="op-support-description">Teslimat ve gönderim</span></span>
            </a>
            <a href="{{ route('contacts', ['subject' => 'Shop iade bilgileri']) }}">
                <span class="op-support-icon"><x-redesign.icon name="refresh-cw" /></span>
                <span class="op-support-text"><strong>İade bilgileri</strong><span class="op-support-description">İade ve değişim</span></span>
            </a>
            <a href="{{ route('contacts', ['subject' => 'Shop destek']) }}">
                <span class="op-support-icon"><x-redesign.icon name="headphones" /></span>
                <span class="op-support-text"><strong>İletişim</strong><span class="op-support-description">Yardım ve destek</span></span>
            </a>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="op-panel" aria-labelledby="product-related">
            <h2 id="product-related">Diğer ürünler</h2>
            <div class="op-related">
                @foreach ($related as $relatedSlug => $item)
                    <a href="{{ route('shop.product', ['slug' => $relatedSlug]) }}">
                        <div class="op-image" aria-hidden="true">
                            @if ($image = \App\Models\ShopSetting::imageUrl($item['image'] ?? null, 'products'))
                                <img src="{{ $image }}" alt="" loading="lazy">
                            @else
                                <x-redesign.icon :name="$item['icon']" />
                            @endif
                        </div>
                        <h3>{{ $item['name'] }}</h3>
                        @if (isset($item['price']))<strong>{{ number_format((float) $item['price'], 2, ',', '.') }} ₺</strong>@endif
                        <span class="op-note">Yakında</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
<script>
(() => {
    const gallery = document.querySelector('[data-product-gallery]');
    if (!gallery || !gallery.hasAttribute('data-multiple')) return;
    const viewport = gallery.querySelector('[data-gallery-viewport]');
    const dots = Array.from(gallery.querySelectorAll('[data-gallery-dot]'));
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    let active = 0, gesture = null, suppressClick = false, frame = 0;
    const clamp = n => Math.max(0, Math.min(dots.length - 1, n));
    const sync = () => {
        frame = 0;
        if (!viewport.clientWidth) return;
        active = clamp(Math.round(viewport.scrollLeft / viewport.clientWidth));
        dots.forEach((dot, i) => dot.setAttribute('aria-current', String(i === active)));
    };
    const go = (index, immediate = false) => {
        viewport.scrollTo({left:clamp(index) * viewport.clientWidth, behavior:immediate || reducedMotion.matches ? 'instant' : 'smooth'});
    };
    dots.forEach((dot, index) => dot.addEventListener('click', () => go(index)));
    viewport.addEventListener('scroll', () => {
        if (!frame) frame = requestAnimationFrame(sync);
    }, {passive:true});
    viewport.addEventListener('keydown', event => {
        if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
        if (!['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return;
        event.preventDefault();
        go(event.key === 'Home' ? 0 : event.key === 'End' ? dots.length - 1 : active + (event.key === 'ArrowRight' ? 1 : -1));
    });
    viewport.addEventListener('pointerdown', event => {
        suppressClick = false;
        if (event.pointerType !== 'mouse' || !event.isPrimary || event.button !== 0 || event.target.closest('.op-photo-zoom')) return;
        gesture = {id:event.pointerId, x:event.clientX, left:viewport.scrollLeft, index:clamp(Math.round(viewport.scrollLeft / viewport.clientWidth)), dragging:false};
    });
    viewport.addEventListener('pointermove', event => {
        if (!gesture || event.pointerId !== gesture.id) return;
        if (!(event.buttons & 1)) { finish(event, true); return; }
        const dx = event.clientX - gesture.x;
        if (!gesture.dragging && Math.abs(dx) < 6) return;
        if (!gesture.dragging) {
            gesture.dragging = true;
            viewport.classList.add('is-dragging');
            viewport.setPointerCapture(event.pointerId);
        }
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
        const target = !cancelled && Math.abs(dx) > threshold
            ? clamp(state.index + (dx < 0 ? 1 : -1)) : nearest;
        viewport.classList.remove('is-dragging');
        if (viewport.hasPointerCapture(event.pointerId)) viewport.releasePointerCapture(event.pointerId);
        go(target);
    }
    viewport.addEventListener('pointerup', finish);
    viewport.addEventListener('pointercancel', event => finish(event, true));
    viewport.addEventListener('lostpointercapture', event => finish(event, true));
    viewport.addEventListener('pointerleave', event => {
        if (gesture && !gesture.dragging) finish(event, true);
    });
    viewport.addEventListener('click', event => {
        if (!suppressClick || event.detail === 0) return;
        suppressClick = false;
        event.preventDefault();
        event.stopImmediatePropagation();
    }, true);
    viewport.addEventListener('dragstart', event => event.preventDefault());
    if ('ResizeObserver' in window) {
        let width = viewport.clientWidth;
        new ResizeObserver(() => {
            if (width === viewport.clientWidth) return;
            width = viewport.clientWidth;
            go(active, true);
        }).observe(viewport);
    }
    sync();
})();
(() => {
    const actions = document.querySelector('[data-product-actions]');
    if (!actions) return;
    const slug = actions.dataset.productSlug;
    const cartKey = 'ografi-shop-cart-v1-{{ auth()->id() ?? "guest" }}';
    const favoriteKey = 'ografi-shop-favorites-v1-{{ auth()->id() ?? "guest" }}';
    const cartButton = actions.querySelector('[data-product-cart]');
    const favoriteButton = actions.querySelector('[data-product-favorite]');
    const cartLabel = actions.querySelector('[data-product-cart-label]');
    const feedback = document.querySelector('[data-product-action-feedback]');
    const read = key => {
        const saved = JSON.parse(localStorage.getItem(key) || '[]');
        return new Set(Array.isArray(saved) ? saved.filter(value => typeof value === 'string') : []);
    };
    const notify = (message, type = 'success') => {
        if (window.ografiToast?.[type]) window.ografiToast[type](message);
        else { feedback.textContent = message; feedback.hidden = false; }
    };
    const render = () => {
        try {
            const inCart = read(cartKey).has(slug);
            const favorite = read(favoriteKey).has(slug);
            cartLabel.textContent = inCart ? 'Sepette' : 'Sepete ekle';
            favoriteButton.setAttribute('aria-pressed', String(favorite));
            favoriteButton.setAttribute('aria-label', favorite ? 'Favorilerden çıkar' : 'Favorilere ekle');
        } catch (_) {}
    };
    cartButton.addEventListener('click', () => {
        try {
            const cart = read(cartKey);
            if (cart.has(slug)) { notify('Bu ürün zaten sepetinde.', 'info'); return; }
            cart.add(slug);
            localStorage.setItem(cartKey, JSON.stringify([...cart]));
            render();
            notify('Ürün sepete eklendi.');
        } catch (_) { notify('Sepet kaydedilemedi.', 'error'); }
    });
    favoriteButton.addEventListener('click', () => {
        try {
            const favorites = read(favoriteKey);
            const removing = favorites.has(slug);
            if (removing) favorites.delete(slug); else favorites.add(slug);
            localStorage.setItem(favoriteKey, JSON.stringify([...favorites]));
            render();
            notify(removing ? 'Ürün favorilerden çıkarıldı.' : 'Ürün favorilere eklendi.');
        } catch (_) { notify('Favoriler kaydedilemedi.', 'error'); }
    });
    window.addEventListener('pageshow', render);
    window.addEventListener('storage', render);
    render();
})();
</script>
@endsection
