@extends('layouts.app')

{{-- Shop profilim sayfası: Enes'in penceredeki beş bölümü sekme olarak (Siparişler, Genel bilgiler, Teslimat, Kurye,
     İndirilebilir), artı Favoriler (Enes, 2026-12-08: "favoriler profilde dursun"; liste tarayıcıda, shop.js). Genel bilgiler
     ve Teslimat onun formları ve betiğiyle çalışır (pages/shop/_profil-formlar). --}}
@section('r6', '1')
@section('r6-fab-yok', '1')
@section('r6-shop-alt-menu', '1')
@section('title', 'Shop profilim')
@section('robots', 'noindex,nofollow')

@php
    $shopProducts = \App\Models\ShopSetting::productsForDisplay();
    $ben = auth()->user();
    $profil = is_array($ben->shop_customer_profile) ? $ben->shop_customer_profile : [];
    $sekmeler = ['siparisler' => 'Siparişler', 'favoriler' => 'Favoriler', 'bilgiler' => 'Genel bilgiler', 'teslimat' => 'Teslimat', 'kurye' => 'Kurye', 'indirilebilir' => 'İndirilebilir'];
    $tarih = fn ($t) => $t?->timezone('Europe/Istanbul')->locale('tr')->translatedFormat('j F Y, H:i');
@endphp

@section('content')
<div class="shp" data-shop data-shop-kullanici="{{ $ben->id }}">
    <div class="shp-k shp-ust-kap">@include('pages.shop._ust', ['aktif' => 'profil'])</div>
    <section class="shp-k shp-ust-alt">
        <a class="shp-geri" href="{{ route('shop') }}"><x-redesign.icon name="chevron-left" />Shop</a>
        <div class="shp-profil-bas">
            <span class="shp-kisi-av"><x-redesign.avatar :user="$ben" :size="56" /></span>
            <div>
                <h1>Shop profilim</h1>
                <p>{{ $ben->displayName() }}@if (filled($profil['district'] ?? null)) · {{ $profil['district'] }} / {{ $profil['province'] }}@endif</p>
            </div>
        </div>
        <div class="shp-sayilar">
            <a href="{{ route('shop.profile') }}"><b>{{ $orders->total() }}</b><span>Sipariş</span></a>
            <a href="{{ route('shop.profile') }}" @class(['sari' => $awaiting > 0])><b>{{ $awaiting }}</b><span>Ödeme bekliyor</span></a>
            <a href="{{ route('shop.profile', ['bolum' => 'favoriler']) }}"><b data-shop-favori-toplam>0</b><span>Favori</span></a>
        </div>
    </section>

    {{-- Enes, 2026-12-08: "aşağı indikçe resimdeki gibi sabit kalsın": sitenin sayfalarındaki sekme çubuğu gibi, kaydırınca üstte kalır. --}}
    <div class="shp-sekme-kap">
        <div class="shp-sekme-kaydir">
            <nav class="shp-sekmeler" aria-label="Shop profilim bölümleri">
                @foreach ($sekmeler as $anahtar => $etiket)
                    <a href="{{ route('shop.profile', $anahtar === 'siparisler' ? [] : ['bolum' => $anahtar]) }}" @class(['aktif' => $tab === $anahtar]) @if ($tab === $anahtar) aria-current="page" @endif>{{ $etiket }}@if ($anahtar === 'favoriler')<i class="nokta" data-shop-favori-nokta hidden></i>@endif</a>
                @endforeach
            </nav>
        </div>
    </div>

    <section class="shp-k shp-profil-bolum">
        @if ($tab === 'siparisler')
            @forelse ($orders as $order)
                @php $step = $order->step(); @endphp
                <article @class(['shp-sip', 'iptal' => $order->isCancelled()])>
                    <div class="shp-sip-ust">
                        <div><b>{{ $order->reference }}</b><small>{{ $tarih($order->created_at) }}</small></div>
                        <span class="cip-d {{ match ($order->status) { 'awaiting_payment' => 'sari', 'paid' => 'mavi-c', 'shipped' => 'yesil', default => 'kirmizi' } }}">{{ $order->statusLabel() }}</span>
                    </div>
                    @if ($step !== null)
                        <div class="shp-sip-cizgi adim-{{ $step }}" aria-hidden="true"><i></i><i></i><i></i></div>
                        <div class="shp-sip-adim adim-{{ $step }}"><span>Ödeme bekleniyor</span><span>Ödendi</span><span>Kargoda</span></div>
                    @endif
                    <div class="shp-sip-kalemler">
                        @foreach ($order->items as $item)
                            <div class="shp-sip-kalem">
                                <span @class(['shp-kucuk-g', 'kaplama' => \App\Support\ShopView::cover($shopProducts[$item->product_slug] ?? [])])>@if ($item->imageUrl())<img src="{{ $item->imageUrl() }}" alt="" loading="lazy">@else @include('pages.shop._ikon', ['ad' => 'paket'])@endif</span>
                                <span class="ad"><b>{{ $item->name }}</b><small>{{ $item->quantity }} adet</small></span>
                                <span class="tutar">{{ \App\Support\ShopOrders::money((float) $item->line_total) }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if ($order->isAwaitingPayment())
                        <div class="shp-sip-odeme">
                            <div class="bilgi-s"><span>Ödeme kodu</span><b><code>{{ $order->reference }}</code></b></div>
                            @if ($bank['ready'])<div class="bilgi-s"><span>IBAN</span><b><code>{{ $bank['iban'] }}</code></b></div>@endif
                            <p>Havale ya da EFT yap, açıklamaya ödeme kodunu yaz. Ödemen görülünce siparişin hazırlanır.</p>
                        </div>
                    @endif
                    <div class="shp-sip-son">
                        <span>Toplam <b>{{ \App\Support\ShopOrders::money((float) $order->total) }}</b></span>
                        @if ($order->isShipped())<span class="shp-sip-not">@include('pages.shop._ikon', ['ad' => 'kargo'])Kargoya verildi, {{ $order->shipped_at?->timezone('Europe/Istanbul')->locale('tr')->translatedFormat('j F') }}</span>@endif
                        @if ($order->isCancelled() && $order->admin_note)<span class="shp-sip-not kirmizi">{{ \Illuminate\Support\Str::limit($order->admin_note, 60) }}</span>@endif
                        <a class="gri" href="{{ route('shop.orders.show', $order->reference) }}">Sipariş detayı</a>
                    </div>
                </article>
            @empty
                <div class="shp-bos"><x-redesign.icon name="shopping-bag" /><b>Henüz siparişin yok</b><span>Sipariş verdiğinde burada görünür.</span><a class="mavi" href="{{ route('shop') }}" style="margin-top:6px">Mağazaya git</a></div>
            @endforelse
            {{ $orders->links('layouts._pagination') }}
        @elseif ($tab === 'favoriler')
            {{-- Favoriler tarayıcıda durur (shop.js); kartlar burada hazır gelir, betik favori olanları açar, en yenisi başta. --}}
            <div class="shp-izgara shp-fav-izgara" data-shop-favori-izgara hidden>
                @foreach ($shopProducts as $favSlug => $favUrun)
                    <div class="shp-fav-hucre" data-shop-favori-kart="{{ $favSlug }}" hidden>@include('pages.shop._kart', ['slug' => $favSlug, 'product' => $favUrun])</div>
                @endforeach
            </div>
            <div class="shp-bos" data-shop-favori-bos-sayfa><x-redesign.icon name="heart" /><b>Henüz favorin yok</b><span>Beğendiğin ürünün kalbine dokun, burada görünsün.</span><a class="mavi" href="{{ route('shop') }}" style="margin-top:6px">Mağazaya git</a></div>
        @elseif (in_array($tab, ['bilgiler', 'teslimat'], true))
            @include('pages.shop._profil-formlar', ['bolum' => $tab])
        @elseif ($tab === 'kurye')
            <div class="shp-bos">@include('pages.shop._ikon', ['ad' => 'kargo'])<b>Aktif gönderin yok</b><span>Kargo ve kurye takip bilgilerin gönderim sistemi açıldığında burada yer alacak.</span></div>
        @else
            <div class="shp-bos"><x-redesign.icon name="file" /><b>İndirilebilir içeriğin yok</b><span>Dijital ürünlerin satışa açıldığında erişim hakkı kazandığın dosyalar burada listelenecek.</span></div>
        @endif
    </section>

    @include('pages.shop._ortak', ['shopProducts' => $shopProducts])
</div>
<script>
(() => {
    // Sekme çubuğu taşarsa kenarlar solar; seçili sekme görünür alana kaydırılır (sitenin sayfa sekmeleri gibi).
    const tabs = document.querySelector('.shp-sekmeler');
    if (!tabs) return;
    const wrap = tabs.parentElement;
    const update = () => {
        wrap.classList.toggle('sol-var', tabs.scrollLeft > 2);
        wrap.classList.toggle('sag-var', tabs.scrollWidth - tabs.clientWidth - tabs.scrollLeft > 2);
    };
    const current = tabs.querySelector('[aria-current="page"]');
    if (current) tabs.scrollLeft = Math.max(0, current.offsetLeft - 16);
    tabs.addEventListener('scroll', update, {passive: true});
    window.addEventListener('resize', update, {passive: true});
    update();
})();
document.addEventListener('DOMContentLoaded', () => {
    const shop = window.ografiShop;
    if (!shop) return;
    const node = document.querySelector('[data-shop-favori-toplam]');
    const grid = document.querySelector('[data-shop-favori-izgara]');
    const empty = document.querySelector('[data-shop-favori-bos-sayfa]');
    const update = () => {
        const favorites = shop.favorites();
        if (node) node.textContent = String(favorites.size);
        if (!grid) return;
        const cells = new Map([...grid.querySelectorAll('[data-shop-favori-kart]')].map(cell => [cell.dataset.shopFavoriKart, cell]));
        cells.forEach((cell, slug) => { cell.hidden = !favorites.has(slug); });
        [...favorites].reverse().forEach(slug => { const cell = cells.get(slug); if (cell) grid.append(cell); });
        grid.hidden = favorites.size === 0;
        if (empty) empty.hidden = favorites.size > 0;
    };
    update();
    // Favoriler sekmesi açıkken eklenen de görülmüş sayılır: alttaki menüdeki ve sekmedeki nokta kalkar.
    if (grid) shop.markFavoritesSeen();
    shop.onChange(() => { update(); if (grid) shop.markFavoritesSeen(); });
});
</script>
@endsection
