@extends('layouts.app')

{{-- Shop ana sayfası da ürün sayfasının genişliğinde (Enes, 2026-12-08: "shop sayfası da ürün detay sayfası genişliğinde
     olsun"): sitenin geniş düzeni (menü ve 1010 px içerik, sağ sütun yok), bilgisayarda dört sütun ürün (shop.css). --}}
@section('r6', '1')
@section('r6-duzen', 'genis')
@section('r6-fab-yok', '1')
@section('r6-shop-alt-menu', '1')
@section('title', 'Shop')
@section('description', 'OgraFi Shop: mağaza ve ürün koleksiyonları.')
@section('canonical', route('shop'))
@section('robots', 'noindex,follow')

@php
    $shopCategories = config('shop.categories', []);
    $shopProducts = \App\Models\ShopSetting::productsForDisplay();
    $shopSlides = \App\Models\ShopSetting::slidesForDisplay();
    $shopCategory = request()->query('kategori');
    if (! is_string($shopCategory) || ! isset($shopCategories[$shopCategory])) {
        $shopCategory = '';
    }
    $shopFilters = \App\Support\ShopCatalogFilter::normalize(request()->query());
    $shopFilterCount = count(array_diff_key($shopFilters, ['q' => true, 'sort' => true]));
    $shopVisible = \App\Support\ShopCatalogFilter::apply($shopProducts, $shopCategory, $shopFilters);
    $shopSearch = $shopFilters['q'] ?? '';
    $shopSorts = ['' => 'Önerilen', 'price_asc' => 'En düşük fiyat', 'price_desc' => 'En yüksek fiyat', 'discount_desc' => 'En yüksek indirim', 'name' => 'Ürün adı (A-Z)'];
@endphp

@section('content')
<div class="shp shp-genis" data-shop data-shop-kullanici="{{ auth()->id() ?? 'guest' }}" aria-labelledby="shop-title">
    <div class="shp-k shp-ust-kap">@include('pages.shop._ust', ['h1' => true])</div>
    <section class="shp-k shp-ust-alt" aria-label="Mağaza tanıtımı">
        <form class="girdi shp-ara shp-ara-tel" method="GET" action="{{ route('shop') }}" role="search">
            <x-redesign.icon name="search" />
            <input type="search" name="q" value="{{ $shopSearch }}" placeholder="Ürünlerde ara" aria-label="Ürünlerde ara" maxlength="80" enterkeyhint="search">
        </form>
        @if (count($shopSlides))
            <div class="shp-vitrin" data-shop-slides>
                <div class="shp-vitrin-pencere" data-shop-viewport>
                    <div class="shp-vitrin-serit" data-shop-track>
                        @foreach ($shopSlides as $slide)
                            <div class="shp-slayt" data-shop-slide @if (! $loop->first) hidden @endif>
                                <div class="shp-slayt-metin">
                                    @if (filled($slide['caption'] ?? null))<span class="shp-slayt-ust">{{ $slide['caption'] }}</span>@endif
                                    <h2 @if ($loop->first) id="shop-title-slide" @endif>{{ $slide['title'] }}</h2>
                                    @if (filled($slide['description'] ?? null))<p>{{ $slide['description'] }}</p>@endif
                                </div>
                                @if ($image = \App\Models\ShopSetting::imageUrl($slide['image'] ?? null, 'slides'))
                                    <img class="shp-slayt-gorsel" src="{{ $image }}" alt="" @unless ($loop->first) loading="lazy" @endunless>
                                @else
                                    <span class="shp-slayt-simge" aria-hidden="true"><x-redesign.icon :name="$slide['icon'] ?? 'shopping-bag'" /></span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="shp-noktalar os-slider-controls" role="group" aria-label="Slayt seçimi" hidden>
                @foreach ($shopSlides as $slide)
                    <button type="button" data-shop-dot="{{ $loop->index }}" aria-label="{{ $loop->iteration }}. slayt: {{ $slide['title'] }}" @if ($loop->first) aria-current="true" @endif></button>
                @endforeach
            </div>
        @endif
        <div class="shp-destek">
            <a href="{{ route('contacts', ['subject' => 'Shop kargo bilgileri']) }}"><span class="shp-destek-ik">@include('pages.shop._ikon', ['ad' => 'kargo'])</span><span><b>Kargo bilgileri</b><small>Teslimat ve gönderim</small></span></a>
            <a href="{{ route('contacts', ['subject' => 'Shop iade bilgileri']) }}"><span class="shp-destek-ik"><x-redesign.icon name="refresh-cw" /></span><span><b>İade bilgileri</b><small>İade ve değişim</small></span></a>
            <a href="{{ route('contacts', ['subject' => 'Shop destek']) }}"><span class="shp-destek-ik"><x-redesign.icon name="headphones" /></span><span><b>İletişim</b><small>Yardım ve destek</small></span></a>
        </div>
    </section>

    <section class="shp-k" aria-labelledby="shop-products" id="urunler">
        <div class="shp-bolum-bas">
            <h2 id="shop-products">@if ($shopSearch !== '') “{{ $shopSearch }}” için sonuçlar @else Ürünler @endif</h2>
            <div class="shp-bas-dugmeler">
                <form class="shp-sirala" method="GET" action="{{ route('shop') }}">
                    @foreach (array_diff_key($shopFilters, ['sort' => true]) + ($shopCategory ? ['kategori' => $shopCategory] : []) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <select name="sort" aria-label="Sıralama" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()">
                        @foreach ($shopSorts as $value => $label)
                            <option value="{{ $value }}" @selected(($shopFilters['sort'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-redesign.icon name="chevron-down" />
                    <noscript><button type="submit">Sırala</button></noscript>
                </form>
                <button type="button" class="shp-filtre" data-shop-filter-open aria-label="Ürünleri filtrele" title="Filtrele" aria-haspopup="dialog" aria-controls="shop-filter-dialog" aria-expanded="false"><x-redesign.icon name="sliders-horizontal" />@if ($shopFilterCount)<span class="shp-filtre-sayi" aria-hidden="true">{{ $shopFilterCount }}</span>@endif</button>
            </div>
        </div>
        <nav class="shp-kategoriler" aria-label="Ürün kategorileri">
            <a href="{{ route('shop', $shopFilters) }}" @if ($shopCategory === '') aria-current="page" @endif><x-redesign.icon name="layout-grid" />Tümü<small>{{ count($shopProducts) }}</small></a>
            @foreach ($shopCategories as $key => $category)
                <a href="{{ route('shop', ['kategori' => $key] + $shopFilters) }}" @if ($shopCategory === $key) aria-current="page" @endif><x-redesign.icon :name="$category[1] ?? 'shopping-bag'" />{{ $category[0] }}<small>{{ collect($shopProducts)->where('category', $key)->count() }}</small></a>
            @endforeach
        </nav>
        @if ($shopFilterCount || $shopSearch !== '')
            <div class="shp-sonuc"><span>{{ $shopVisible->count() }} ürün bulundu</span><a href="{{ route('shop', $shopCategory ? ['kategori' => $shopCategory] : []) }}">Aramayı ve filtreleri temizle</a></div>
        @endif
        @if ($shopVisible->isNotEmpty())
            <div class="shp-izgara">
                @foreach ($shopVisible as $slug => $item)
                    @include('pages.shop._kart', ['slug' => $slug, 'product' => $item])
                @endforeach
            </div>
        @else
            <div class="shp-bos"><x-redesign.icon name="search-x" /><b>{{ $shopFilterCount || $shopSearch !== '' ? 'Aramana uygun ürün bulunamadı' : 'Bu kategoride henüz ürün yok' }}</b></div>
        @endif
    </section>

    <dialog class="shp-modal dar" id="shop-filter-dialog" aria-labelledby="shop-filter-title">
        <div class="shp-modal-bas">
            <h2 id="shop-filter-title">Filtrele</h2>
            <form method="dialog"><button type="submit" class="idug" aria-label="Kapat"><x-redesign.icon name="x" /></button></form>
        </div>
        <form class="shp-filtre-form" method="GET" action="{{ route('shop') }}">
            @if ($shopCategory)<input type="hidden" name="kategori" value="{{ $shopCategory }}">@endif
            @if ($shopSearch !== '')<input type="hidden" name="q" value="{{ $shopSearch }}">@endif
            @if (isset($shopFilters['sort']))<input type="hidden" name="sort" value="{{ $shopFilters['sort'] }}">@endif
            <fieldset>
                <legend>Fiyat aralığı (₺)</legend>
                <div class="shp-filtre-iki">
                    <label class="girdi"><input name="min_price" type="number" min="0" max="99999999" step="0.01" placeholder="En düşük" aria-label="En düşük fiyat" value="{{ $shopFilters['min_price'] ?? '' }}"></label>
                    <label class="girdi"><input name="max_price" type="number" min="0" max="99999999" step="0.01" placeholder="En yüksek" aria-label="En yüksek fiyat" value="{{ $shopFilters['max_price'] ?? '' }}"></label>
                </div>
            </fieldset>
            <label class="shp-onay-kutusu"><input type="checkbox" name="discount" value="1" @checked(isset($shopFilters['discount']))> Sadece indirimli ürünler</label>
            <label>
                <span>Stok durumu</span>
                <span class="girdi"><select name="stock" aria-label="Stok durumu">
                    <option value="">Tümü</option>
                    <option value="in" @selected(($shopFilters['stock'] ?? '') === 'in')>Stokta olanlar</option>
                    <option value="out" @selected(($shopFilters['stock'] ?? '') === 'out')>Tükenenler</option>
                    <option value="unknown" @selected(($shopFilters['stock'] ?? '') === 'unknown')>Stok belirtilmemiş</option>
                </select><x-redesign.icon name="chevron-down" /></span>
            </label>
            <div class="shp-filtre-dugmeler">
                <a class="gri b" href="{{ route('shop', array_filter(['kategori' => $shopCategory ?: null, 'q' => $shopSearch ?: null, 'sort' => $shopFilters['sort'] ?? null])) }}">Temizle</a>
                <button type="submit" class="mavi b">Uygula</button>
            </div>
        </form>
    </dialog>

    @include('pages.shop._ortak', ['shopProducts' => $shopProducts])
</div>

<script>
(() => {
    const button = document.querySelector('[data-shop-filter-open]');
    const dialog = document.getElementById('shop-filter-dialog');
    if (!button || !dialog || typeof dialog.showModal !== 'function') return;
    button.addEventListener('click', () => {
        if (!dialog.open) {
            dialog.showModal();
            button.setAttribute('aria-expanded', 'true');
        }
    });
    dialog.addEventListener('close', () => {
        button.setAttribute('aria-expanded', 'false');
        button.focus({preventScroll:true});
    });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const r = dialog.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
    });
    const min = dialog.querySelector('[name=min_price]');
    const max = dialog.querySelector('[name=max_price]');
    const validate = () => max.setCustomValidity(min.value !== '' && max.value !== '' && Number(max.value) < Number(min.value) ? 'En yüksek fiyat en düşük fiyattan küçük olamaz.' : '');
    min.addEventListener('input', validate);
    max.addEventListener('input', validate);
})();
(() => {
    const root = document.querySelector('[data-shop-slides]');
    if (!root) return;
    const viewport = root.querySelector('[data-shop-viewport]');
    const track = root.querySelector('[data-shop-track]');
    const slides = Array.from(root.querySelectorAll('[data-shop-slide]'));
    const controls = document.querySelector('.os-slider-controls');
    if (!viewport || !track || slides.length < 2 || !controls) return;
    const dots = Array.from(controls.querySelectorAll('[data-shop-dot]'));
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const count = slides.length;
    let current = 0, position = 1, timer = null, settleTimer = null, gesture = null;
    const makeClone = slide => {
        const clone = slide.cloneNode(true);
        clone.hidden = false;
        clone.removeAttribute('data-shop-slide');
        clone.querySelectorAll('[id]').forEach(node => node.removeAttribute('id'));
        clone.setAttribute('aria-hidden', 'true');
        clone.inert = true;
        clone.querySelectorAll('img').forEach(img => { img.loading = 'eager'; });
        return clone;
    };
    track.prepend(makeClone(slides[count - 1]));
    track.append(makeClone(slides[0]));
    slides.forEach(slide => { slide.hidden = false; });
    const render = (animate = false, offset = 0) => {
        track.style.transition = animate && !reducedMotion.matches ? 'transform .28s cubic-bezier(.22,.75,.25,1)' : 'none';
        track.style.transform = 'translate3d(calc(' + (-position * 100) + '% + ' + offset + 'px),0,0)';
    };
    const updateDots = () => {
        slides.forEach((slide, i) => { slide.setAttribute('aria-hidden', String(i !== current)); slide.inert = i !== current; });
        dots.forEach((dot, i) => { if (i === current) dot.setAttribute('aria-current', 'true'); else dot.removeAttribute('aria-current'); });
    };
    const settle = () => {
        if (settleTimer !== null) window.clearTimeout(settleTimer);
        settleTimer = null;
        if (position === 0 || position === count + 1) { position = current + 1; render(); }
    };
    const stopAutoplay = () => { if (timer !== null) window.clearTimeout(timer); timer = null; };
    const scheduleAutoplay = () => {
        stopAutoplay();
        if (document.hidden || gesture) return;
        timer = window.setTimeout(() => { move(1); scheduleAutoplay(); }, 5000);
    };
    const move = step => {
        settle();
        position += step;
        current = (current + step + count) % count;
        updateDots();
        render(true);
        if (position === 0 || position === count + 1) {
            if (reducedMotion.matches) settle();
            else settleTimer = window.setTimeout(settle, 320);
        }
    };
    track.addEventListener('transitionend', event => { if (event.target === track && event.propertyName === 'transform') settle(); });
    controls.hidden = false;
    dots.forEach((dot, i) => dot.addEventListener('click', () => { settle(); position = i + 1; current = i; updateDots(); render(true); scheduleAutoplay(); }));
    viewport.addEventListener('dragstart', event => event.preventDefault());
    viewport.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.button !== 0 || gesture) return;
        stopAutoplay(); settle(); render();
        gesture = {id:event.pointerId, x:event.clientX, y:event.clientY, dx:0, axis:null, started:performance.now()};
        try { viewport.setPointerCapture(event.pointerId); } catch (_) {}
    });
    viewport.addEventListener('pointermove', event => {
        if (!gesture || event.pointerId !== gesture.id) return;
        const dx = event.clientX - gesture.x, dy = event.clientY - gesture.y;
        if (!gesture.axis && Math.max(Math.abs(dx),Math.abs(dy)) > 7) gesture.axis = Math.abs(dx) > Math.abs(dy) ? 'x' : 'y';
        if (gesture.axis !== 'x') return;
        gesture.dx = Math.max(-viewport.clientWidth, Math.min(viewport.clientWidth, dx));
        render(false, gesture.dx);
    });
    const finish = (event, cancelled = false) => {
        if (!gesture || (event && event.pointerId !== gesture.id)) return;
        const {dx, axis, started} = gesture;
        const id = gesture.id;
        gesture = null;
        if (viewport.hasPointerCapture(id)) viewport.releasePointerCapture(id);
        const threshold = Math.min(65, viewport.clientWidth * .18);
        const fastSwipe = Math.abs(dx) > 22 && Math.abs(dx) / Math.max(1,performance.now() - started) > .5;
        if (!cancelled && axis === 'x' && (Math.abs(dx) >= threshold || fastSwipe)) move(dx < 0 ? 1 : -1);
        else render(true);
        scheduleAutoplay();
    };
    viewport.addEventListener('pointerup', event => finish(event));
    viewport.addEventListener('pointercancel', event => finish(event, true));
    viewport.addEventListener('lostpointercapture', event => finish(event, true));
    window.addEventListener('blur', () => finish(null,true));
    document.addEventListener('visibilitychange', () => { if (document.hidden) finish(null,true); scheduleAutoplay(); });
    updateDots(); render(); scheduleAutoplay();
})();
</script>
@endsection
