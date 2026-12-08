@extends('layouts.app')

{{-- Shop ödeme sayfası: sepet (tarayıcıdan), teslimat adresi (Shop profilim), havale/EFT, ön bilgilendirme formu ve mesafeli
     satış sözleşmesi onayı, sipariş. Fiyat, stok ve metinler sunucudan gelir (shop.orders.preview); sipariş shop.orders.store.
     PRO'nun ödeme sayfası pages.shop-checkout'tur, buna dokunulmadı. --}}
@section('r6', '1')
@section('r6-fab-yok', '1')
@section('r6-shop-alt-menu', '1')
@section('title', 'Ödeme')
@section('robots', 'noindex,nofollow')

@php
    $shopProducts = $products;
    $profile = auth()->user()?->shop_customer_profile;
    $profile = is_array($profile) ? $profile : [];
@endphp

@section('content')
<div class="shp" data-shop data-shop-kullanici="{{ auth()->id() ?? 'guest' }}">
    <div class="shp-k shp-ust-kap">@include('pages.shop._ust')</div>
    <section class="shp-k shp-ust-alt" data-odeme
        data-onizleme="{{ auth()->check() ? route('shop.orders.preview') : '' }}"
        data-gonder="{{ auth()->check() ? route('shop.orders.store') : '' }}"
        data-profil-tamam="{{ $profileComplete ? '1' : '0' }}">
        <a class="shp-geri" href="{{ route('shop') }}"><x-redesign.icon name="chevron-left" />Alışverişe devam et</a>
        <div class="shp-bolum-bas" style="margin-top:6px"><h1 class="shp-baslik" style="font-size:17px;line-height:24px">Sepetin</h1><span class="cip-d" data-odeme-sayi>0 ürün</span></div>
        <div class="shp-satirlar" data-odeme-liste style="margin-top:6px"></div>
        <div class="shp-bos" data-odeme-bos hidden>@include('pages.shop._ikon', ['ad' => 'sepet'])<b>Sepetin boş</b><span>Beğendiğin ürünleri mağazadan sepete ekleyebilirsin.</span><a class="mavi" href="{{ route('shop') }}" style="margin-top:6px">Mağazaya git</a></div>
    </section>

    @guest
        <section class="shp-k" data-odeme-dolu>
            <div class="shp-bos" style="padding:20px 12px"><x-redesign.icon name="user-round" /><b>Sipariş için giriş yap</b><span>Siparişlerini ve teslimat adresini OgraFi hesabında tutarız.</span>
                <a class="mavi b" href="{{ route('login') }}" style="margin-top:8px">Giriş yap</a></div>
        </section>
    @else
        @unless (auth()->user()->hasVerifiedEmail())
            <section class="shp-k" data-odeme-dolu>
                <div class="shp-adres eksik" style="margin-top:0">
                    <x-redesign.icon name="mail" />
                    <div><b>E-posta adresini doğrula</b>Sipariş verebilmek için önce e-posta adresini doğrulaman gerekir.</div>
                    <a href="{{ route('verification.notice') }}">Doğrula</a>
                </div>
            </section>
        @endunless
        <section class="shp-k" data-odeme-dolu>
            <div class="shp-bolum-bas"><h2>Teslimat adresi</h2></div>
            @if ($profileComplete)
                <div class="shp-adres">
                    <x-redesign.icon name="map-pin" />
                    <div><b>{{ trim(($profile['first_name'] ?? '').' '.($profile['last_name'] ?? '')) }} · {{ $profile['phone'] ?? '' }}</b>{{ $profile['address'] ?? '' }}<br>{{ $profile['neighborhood'] ?? '' }}, {{ $profile['district'] ?? '' }} / {{ $profile['province'] ?? '' }}</div>
                    <a href="{{ route('shop.profile', ['bolum' => 'teslimat']) }}">Değiştir</a>
                </div>
            @else
                <div class="shp-adres eksik">
                    <x-redesign.icon name="map-pin" />
                    <div><b>Teslimat bilgilerin eksik</b>Sipariş için Shop profilimde ad, soyad, telefon ve teslimat adresini tamamla.</div>
                    <a href="{{ route('shop.profile', ['bolum' => filled($profile['first_name'] ?? null) ? 'teslimat' : 'bilgiler']) }}">Tamamla</a>
                </div>
            @endif
        </section>

        <section class="shp-k" data-odeme-dolu>
            <div class="shp-bolum-bas"><h2>Ödeme yöntemi</h2></div>
            <div class="shp-yontem secili">
                <x-redesign.icon name="landmark" />
                <div><b>Havale / EFT</b><span>Siparişi oluşturunca ödeme kodun ve IBAN görünür</span></div>
                <span class="shp-radyo" aria-hidden="true"></span>
            </div>
            <div class="shp-yontem pasif" aria-disabled="true">
                <x-redesign.icon name="credit-card" />
                <div><b>Kart ile ödeme</b><span>Yakında</span></div>
                <span class="shp-radyo" aria-hidden="true"></span>
            </div>
        </section>

        <section class="shp-k shp-toplamlar" data-odeme-dolu>
            <div class="shp-bolum-bas" style="margin-bottom:4px"><h2>Sipariş özeti</h2></div>
            <div class="bilgi-s"><span data-odeme-urun-etiket>Ürünler</span><b data-odeme-ara>—</b></div>
            <div class="bilgi-s indirim" data-odeme-indirim-satir hidden><span>İndirim</span><b data-odeme-indirim></b></div>
            <div class="bilgi-s toplam"><span>Toplam</span><b data-odeme-toplam>—</b></div>
            <label class="shp-onay">
                <input type="checkbox" data-odeme-onay>
                <span><button type="button" class="bag" data-metin-ac="pre_information">Ön bilgilendirme formunu</button> ve <button type="button" class="bag" data-metin-ac="contract">mesafeli satış sözleşmesini</button> okudum, onaylıyorum.</span>
            </label>
            <p class="shp-kvkk"><x-redesign.icon name="shield-check" /><span>Kişisel verilerin @if (filled($legal['kvkk_url']))<a href="{{ $legal['kvkk_url'] }}" target="_blank" rel="noopener">KVKK aydınlatma metnine</a>@else KVKK aydınlatma metnine @endif göre işlenir.</span></p>
            <p class="shp-hata" data-odeme-hata role="alert"></p>
            <button type="button" class="mavi b tam" data-odeme-gonder disabled style="margin-top:12px">Siparişi oluştur</button>
            <p class="shp-not">Siparişin oluşunca ödeme kodun ve IBAN gösterilir, sözleşmenin bir kopyası e-postana gelir. Ödemen onaylanınca siparişin hazırlanır.</p>
        </section>

        <dialog class="shp-modal" data-metin-pencere aria-labelledby="shop-metin-baslik">
            <div class="shp-modal-bas"><h2 id="shop-metin-baslik" data-metin-baslik></h2><form method="dialog"><button type="submit" class="idug" aria-label="Kapat"><x-redesign.icon name="x" /></button></form></div>
            <div class="shp-metin-kutu" data-metin-icerik></div>
            <button type="button" class="mavi b tam" data-metin-onayla style="margin-top:14px">Okudum, onaylıyorum</button>
        </dialog>
    @endguest

    @include('pages.shop._ortak', ['shopProducts' => $shopProducts])
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('[data-odeme]');
    const shop = window.ografiShop;
    if (!page || !shop) return;
    const list = page.querySelector('[data-odeme-liste]');
    const empty = page.querySelector('[data-odeme-bos]');
    const filled = document.querySelectorAll('[data-odeme-dolu]');
    const count = page.querySelector('[data-odeme-sayi]');
    const sub = document.querySelector('[data-odeme-ara]');
    const subLabel = document.querySelector('[data-odeme-urun-etiket]');
    const discRow = document.querySelector('[data-odeme-indirim-satir]');
    const disc = document.querySelector('[data-odeme-indirim]');
    const total = document.querySelector('[data-odeme-toplam]');
    const accept = document.querySelector('[data-odeme-onay]');
    const submit = document.querySelector('[data-odeme-gonder]');
    const error = document.querySelector('[data-odeme-hata]');
    const textDialog = document.querySelector('[data-metin-pencere]');
    const previewUrl = page.dataset.onizleme;
    const storeUrl = page.dataset.gonder;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let preview = null, busy = false, timer = 0, sequence = 0;

    const ready = () => !!preview && Object.keys(preview.problems || {}).length === 0 && preview.profile_complete && preview.count > 0;
    const syncButton = () => { if (submit) submit.disabled = busy || !accept?.checked || !ready(); };
    function render(cart) {
        const entries = Object.entries(cart);
        list.replaceChildren(...entries.map(([slug, qty]) => shop.cartRow(slug, qty, {problem: preview?.problems?.[slug]})));
        const local = shop.totals(cart);
        empty.hidden = local.count > 0;
        filled.forEach(node => { node.hidden = local.count === 0; });
        count.textContent = local.count + ' ürün';
        if (subLabel) subLabel.textContent = 'Ürünler (' + local.count + ')';
        if (sub && (!preview || !previewUrl)) {
            sub.textContent = local.complete ? shop.money(local.list) : 'Belirlenmedi';
            total.textContent = local.complete ? shop.money(local.sum) : 'Belirlenmedi';
            discRow.hidden = !(local.complete && local.discount > 0.004);
            disc.textContent = '−' + shop.money(local.discount);
        }
        syncButton();
    }
    async function refresh() {
        if (!previewUrl) return;
        const cart = shop.cart();
        if (!Object.keys(cart).length) { preview = null; render(cart); return; }
        const mine = ++sequence;
        try {
            const response = await fetch(previewUrl, {method:'POST', credentials:'same-origin', headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'}, body:JSON.stringify({items:cart})});
            if (mine !== sequence) return;
            if (!response.ok) throw new Error(response.status === 419 ? 'Oturumun sona erdi. Sayfayı yenile.' : response.status === 403 ? 'Sipariş için önce e-posta adresini doğrula.' : 'Sepet denetlenemedi. Sayfayı yenile.');
            preview = await response.json();
            sub.textContent = preview.subtotal;
            total.textContent = preview.total;
            discRow.hidden = !preview.discount;
            disc.textContent = preview.discount || '';
            const problems = Object.values(preview.problems || {});
            error.textContent = problems.length ? 'Sepetindeki bazı ürünlerde sorun var, işaretli satırları düzelt.' : (!preview.profile_complete ? 'Sipariş için teslimat bilgilerini tamamla.' : '');
            render(shop.cart());
        } catch (e) { error.textContent = e.message; preview = null; syncButton(); }
    }
    const schedule = () => { window.clearTimeout(timer); timer = window.setTimeout(refresh, 250); };
    shop.onChange(cart => { render(cart); schedule(); });
    render(shop.cart());
    refresh();

    accept?.addEventListener('change', syncButton);
    document.querySelectorAll('[data-metin-ac]').forEach(button => button.addEventListener('click', () => {
        const which = button.dataset.metinAc;
        textDialog.querySelector('[data-metin-baslik]').textContent = which === 'contract' ? 'Mesafeli satış sözleşmesi' : 'Ön bilgilendirme formu';
        textDialog.querySelector('[data-metin-icerik]').textContent = preview?.[which] || 'Metin, sepetin denetlenince görünür.';
        textDialog.showModal();
    }));
    textDialog?.querySelector('[data-metin-onayla]')?.addEventListener('click', () => { accept.checked = true; textDialog.close(); syncButton(); });
    textDialog?.addEventListener('click', event => {
        if (event.target !== textDialog) return;
        const r = textDialog.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) textDialog.close();
    });
    submit?.addEventListener('click', async () => {
        if (submit.disabled || busy) return;
        busy = true; syncButton(); submit.textContent = 'Sipariş oluşturuluyor…'; error.textContent = '';
        try {
            const response = await fetch(storeUrl, {method:'POST', credentials:'same-origin', headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'}, body:JSON.stringify({items:shop.cart(), legal:'1'})});
            const data = await response.json().catch(() => ({}));
            if (response.status === 201 && data.url) { shop.clear(); window.location.assign(data.url); return; }
            throw new Error(Object.values(data.errors || {}).flat()[0] || (response.status === 419 ? 'Oturumun sona erdi. Sayfayı yenileyip tekrar dene.' : 'Sipariş oluşturulamadı. Tekrar dene.'));
        } catch (e) {
            error.textContent = e.message;
            submit.textContent = 'Siparişi oluştur';
            busy = false;
            refresh();
        }
    });
});
</script>
@endsection
