@extends('layouts.app')

{{-- Sipariş sayfası (yalnız alıcıya): durum, havale bilgileri (Pro gibi ödeme kodu ve IBAN), ürünler, adres, onaylanan metinler. --}}
@section('r6', '1')
@section('r6-fab-yok', '1')
@section('r6-shop-alt-menu', '1')
@section('title', 'Sipariş '.$order->reference)
@section('robots', 'noindex,nofollow')

@php
    $shopProducts = \App\Models\ShopSetting::productsForDisplay();
    $step = $order->step();
    $durumRenk = match ($order->status) {
        \App\Models\ShopOrder::STATUS_AWAITING_PAYMENT => 'sari',
        \App\Models\ShopOrder::STATUS_PAID => 'mavi-c',
        \App\Models\ShopOrder::STATUS_SHIPPED => 'yesil',
        default => 'kirmizi',
    };
    $durumIkon = match ($order->status) {
        \App\Models\ShopOrder::STATUS_AWAITING_PAYMENT => 'clock',
        \App\Models\ShopOrder::STATUS_PAID => 'circle-check',
        \App\Models\ShopOrder::STATUS_SHIPPED => 'kargo',
        default => 'circle-x',
    };
    $tarih = fn ($t) => $t?->timezone('Europe/Istanbul')->locale('tr')->translatedFormat('j F Y, H:i');
@endphp

@section('content')
<div class="shp" data-shop data-shop-kullanici="{{ auth()->id() }}">
    <div class="shp-k shp-ust-kap">@include('pages.shop._ust')</div>
    <section class="shp-k shp-ust-alt">
        <a class="shp-geri" href="{{ route('shop.profile') }}"><x-redesign.icon name="chevron-left" />Siparişlerim</a>
        <div class="shp-tamam" style="margin-top:6px">
            <span @class(['shp-tamam-ik', 'sari' => $order->isAwaitingPayment() && ! $justPlaced, 'kirmizi' => $order->isCancelled()])>@include('pages.shop._ikon', ['ad' => $justPlaced ? 'check' : ($order->isCancelled() ? 'x' : $durumIkon)])</span>
            <h1>{{ $justPlaced ? 'Siparişin alındı' : 'Sipariş '.$order->reference }}</h1>
            <p>{{ $order->reference }} · {{ $tarih($order->created_at) }}</p>
            <span class="cip-d {{ $durumRenk }}">@include('pages.shop._ikon', ['ad' => $durumIkon]){{ $order->statusLabel() }}</span>
        </div>
        @if ($step !== null)
            <div class="shp-takip" aria-label="Sipariş durumu">
                @foreach (['Ödeme bekleniyor', 'Ödendi', 'Kargoda'] as $i => $label)
                    <div @class(['bitti' => $i < $step || $step === 2, 'simdi' => $i === $step && $step === 0])>{{ $label }}</div>
                @endforeach
            </div>
        @elseif ($order->admin_note)
            <p class="shp-not">{{ $order->admin_note }}</p>
        @endif
    </section>

    @if ($order->isAwaitingPayment())
        <section class="shp-k shp-odeme" aria-labelledby="odeme-baslik">
            <div class="shp-bolum-bas"><h2 id="odeme-baslik">Ödeme</h2></div>
            <p class="shp-odeme-acik">Havale ya da EFT yap, açıklamaya ödeme kodunu yaz. Ödemen görülünce siparişin hazırlanır, bildirim gelir.</p>
            <div class="bilgi-s"><span>Tutar</span><b>{{ \App\Support\ShopOrders::money((float) $order->total) }}</b></div>
            <div class="bilgi-s"><span>Ödeme kodu</span><b><code data-kopya-deger>{{ $order->reference }}</code><button class="idug kucuk" type="button" data-kopyala aria-label="Ödeme kodunu kopyala"><x-redesign.icon name="copy" /></button></b></div>
            @if ($bank['ready'])
                <div class="bilgi-s"><span>Alıcı</span><b>{{ $bank['name'] }}</b></div>
                @if (filled($bank['type']))<div class="bilgi-s"><span>Hesap türü</span><b>{{ $bank['type'] }}</b></div>@endif
                @if (filled($bank['bank']))<div class="bilgi-s"><span>Banka</span><b>{{ $bank['bank'] }}</b></div>@endif
                <div class="bilgi-s"><span>IBAN</span><b><code data-kopya-deger>{{ $bank['iban'] }}</code><button class="idug kucuk" type="button" data-kopyala aria-label="IBAN'ı kopyala"><x-redesign.icon name="copy" /></button></b></div>
            @else
                <div class="kisa-b"><x-redesign.icon name="info" /><div class="g"><b>Banka bilgileri henüz eklenmedi</b><span>Ödeme için destek ekibine bu kodla yazabilirsin.</span></div><a class="gri" href="{{ route('contacts', ['subject' => 'Shop ödeme '.$order->reference]) }}">Yaz</a></div>
            @endif
            <div class="shp-iki">
                <a class="gri b" href="{{ route('shop.profile') }}">Siparişlerim</a>
                <a class="mavi b" href="{{ route('shop') }}">Alışverişe devam et</a>
            </div>
        </section>
    @endif

    <section class="shp-k" aria-labelledby="ozet-baslik">
        <div class="shp-bolum-bas"><h2 id="ozet-baslik">Sipariş özeti</h2><span class="cip-d">{{ $order->item_count }} ürün</span></div>
        <div class="shp-satirlar" style="margin-top:6px">
            @foreach ($order->items as $item)
                <div class="shp-satir sade">
                    <span @class(['shp-kucuk-g', 'kaplama' => \App\Support\ShopView::cover($shopProducts[$item->product_slug] ?? [])])>@if ($item->imageUrl())<img src="{{ $item->imageUrl() }}" alt="" loading="lazy">@else @include('pages.shop._ikon', ['ad' => 'paket'])@endif</span>
                    <div class="shp-satir-ad"><b>{{ $item->name }}</b><small>{{ $item->quantity }} adet · {{ \App\Support\ShopOrders::money((float) $item->unit_price) }}</small></div>
                    <div class="shp-satir-tutar">@if ($item->list_price)<s>{{ \App\Support\ShopOrders::money((float) $item->list_price * $item->quantity) }}</s>@endif{{ \App\Support\ShopOrders::money((float) $item->line_total) }}</div>
                </div>
            @endforeach
        </div>
        <div class="shp-toplamlar" style="margin-top:6px">
            @if ((float) $order->discount > 0)
                <div class="bilgi-s indirim"><span>İndirim</span><b>−{{ \App\Support\ShopOrders::money((float) $order->discount) }}</b></div>
            @endif
            <div class="bilgi-s toplam"><span>Toplam</span><b>{{ \App\Support\ShopOrders::money((float) $order->total) }}</b></div>
        </div>
        <div class="shp-adres">
            <x-redesign.icon name="map-pin" />
            <div><b>{{ $order->customer_name }} · {{ $order->customer_phone }}</b>{{ $order->address }}<br>{{ $order->neighborhood }}, {{ $order->district }} / {{ $order->province }}</div>
        </div>
    </section>

    <section class="shp-k">
        <details class="shp-metinler">
            <summary>Onayladığın metinler<x-redesign.icon name="chevron-down" /></summary>
            <div class="shp-metin-kutu">{{ $order->pre_information }}</div>
            <div class="shp-metin-kutu">{{ $order->contract }}</div>
        </details>
    </section>

    @include('pages.shop._ortak', ['shopProducts' => $shopProducts])
</div>
<script>
document.querySelectorAll('[data-kopyala]').forEach(button => button.addEventListener('click', async () => {
    const value = button.closest('b')?.querySelector('[data-kopya-deger]')?.textContent.trim() || '';
    try { await navigator.clipboard.writeText(value); window.ografiToast?.success('Kopyalandı.'); }
    catch (_) { window.ografiToast?.error('Kopyalanamadı, elle seç.'); }
}));
</script>
@endsection
