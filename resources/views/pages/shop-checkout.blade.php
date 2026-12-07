@extends('layouts.app')

@section('r6', '1')
@section('r6-fab-yok', '1')
@php
    $isProCheckout = isset($proPlan);
    $googlePayTest = $isProCheckout || request()->query('google-pay') === 'test';
    $returnUrl = $isProCheckout ? route('settings.section', 'pro') : route('shop');
@endphp
@section('title', $isProCheckout ? 'PRO ödeme' : 'Ödeme | Shop')
@section('robots', 'noindex,nofollow')

@push('head')
<style>
    .og-checkout{--co-card:var(--card,#fff);--co-ink:var(--ink,#17191c);--co-muted:var(--muted,#61666c);--co-line:var(--line,#e5e7eb);--co-chip:var(--chip,#f2f3f5);--co-accent:var(--accent,#0b5dd7);color:var(--co-ink);min-width:0;font-size:14px;line-height:1.5}
    .og-checkout *{box-sizing:border-box}
    .og-checkout [hidden]{display:none!important}
    .og-checkout h1,.og-checkout h2,.og-checkout p{margin:0}
    .og-checkout a{text-decoration:none}
    .og-checkout :is(a,button):focus-visible{outline:2px solid var(--co-accent);outline-offset:3px}
    .og-checkout .co-head{padding:18px 20px;background:var(--co-card);border-radius:16px;margin-bottom:10px}
    .og-checkout .co-back{display:inline-flex;align-items:center;gap:5px;color:var(--co-muted);margin-bottom:12px;font-size:12px}
    .og-checkout .co-back:hover{color:var(--co-accent)}
    .og-checkout .co-back svg{width:15px;height:15px}
    .og-checkout .co-heading{display:flex;align-items:center;gap:11px}
    .og-checkout .co-heading-icon{display:grid;place-items:center;width:42px;height:42px;flex:none;background:var(--co-chip);border-radius:12px;color:var(--co-ink)}
    .og-checkout .co-heading-icon svg{width:22px;height:22px}
    .og-checkout h1{font-size:23px;line-height:1.25;font-weight:650;letter-spacing:-.3px}
    .og-checkout h2{font-size:15px;line-height:1.4;font-weight:600}
    .og-checkout .co-muted{color:var(--co-muted);font-size:12px;line-height:1.5}
    .og-checkout .co-heading .co-muted{margin-top:3px}
    .og-checkout .co-grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:10px;align-items:start}
    .og-checkout .co-products,.og-checkout .co-summary{background:var(--co-card);border-radius:16px;padding:16px;min-width:0}
    .og-checkout .co-section-head{display:flex;align-items:center;justify-content:space-between;gap:8px;padding-bottom:12px;border-bottom:1px solid var(--co-line)}
    .og-checkout .co-count{font-size:11px;color:var(--co-muted);background:var(--co-chip);border-radius:7px;padding:3px 7px;white-space:nowrap}
    .og-checkout .co-list{display:grid;gap:0}
    .og-checkout .co-item{display:flex;gap:10px;align-items:center;padding:14px 0;border-bottom:1px solid var(--co-line);min-width:0}
    .og-checkout .co-item:last-child{border-bottom:0;padding-bottom:0}
    .og-checkout .co-thumb{flex:0 0 76px;width:76px;height:76px;display:grid;place-items:center;background:var(--co-chip);border-radius:10px;overflow:hidden;color:var(--co-muted)}
    .og-checkout .co-thumb img{display:block;width:100%;height:100%;object-fit:contain}
    .og-checkout .co-thumb svg{width:25px;height:25px}
    .og-checkout .co-info{flex:1;min-width:0;display:grid;gap:4px}
    .og-checkout .co-info a{color:inherit;font-weight:550;font-size:13px;line-height:1.4;overflow-wrap:anywhere}
    .og-checkout .co-info a:hover{color:var(--co-accent)}
    .og-checkout .co-price{font-size:14px;font-weight:600;line-height:1.4;font-variant-numeric:tabular-nums}
    .og-checkout .co-remove{display:grid;place-items:center;flex:0 0 30px;width:30px;height:30px;border:0;border-radius:8px;background:transparent;color:var(--co-muted);cursor:pointer}
    .og-checkout .co-remove:hover{background:var(--co-chip);color:#e34b62}
    .og-checkout .co-remove svg{width:17px;height:17px}
    .og-checkout .co-summary{display:grid;gap:13px}
    .og-checkout .co-line{display:flex;justify-content:space-between;gap:8px;align-items:baseline;font-variant-numeric:tabular-nums}
    .og-checkout .co-line strong{font-size:13px;font-weight:600;text-align:right;overflow-wrap:anywhere}
    .og-checkout .co-line>span:last-child{text-align:right}
    .og-checkout .co-total{border-top:1px solid var(--co-line);padding-top:13px;font-size:14px;font-weight:600}
    .og-checkout .co-total [data-checkout-total]{font-size:21px;letter-spacing:-.4px;overflow-wrap:anywhere}
    .og-checkout .co-pay{display:flex;align-items:center;justify-content:center;gap:7px;width:100%;min-height:42px;border:0;border-radius:10px;background:var(--co-chip);color:var(--co-muted);font:inherit;font-size:13px;font-weight:500;text-align:center;cursor:not-allowed;padding:9px}
    .og-checkout .co-pay svg{width:16px;height:16px;flex:none}
    .og-checkout .co-google-pay{min-width:0;width:100%;height:44px}
    .og-checkout .co-google-pay>div,.og-checkout .co-google-pay button{width:100%}
    .og-checkout .co-test-result{background:var(--co-card);border-radius:16px;padding:24px 18px;display:grid;gap:13px;justify-items:center;text-align:center}
    .og-checkout .co-test-result h2{font-size:20px}
    .og-checkout .co-test-check{display:grid;place-items:center;width:48px;height:48px;border-radius:50%;background:var(--co-chip);color:#16803d}
    .og-checkout .co-test-check svg{width:27px;height:27px}
    .og-checkout .co-test-details{display:grid;gap:9px;width:100%;max-width:360px;border:1px solid var(--co-line);padding:14px;border-radius:12px;text-align:left}
    .og-checkout .co-test-error{font-size:12px;color:var(--co-ink);overflow-wrap:anywhere}
    .og-checkout [aria-busy=true] .co-google-pay{pointer-events:none;opacity:.65}
    .og-checkout .co-availability{display:flex;align-items:flex-start;gap:8px;padding:10px;background:var(--co-chip);border-radius:9px}
    .og-checkout .co-availability svg{width:16px;height:16px;flex:none;margin-top:1px;color:var(--co-muted)}
    .og-checkout .co-availability strong{display:block;font-size:12px;font-weight:550;margin-bottom:2px}
    .og-checkout .co-availability p{font-size:11px;line-height:1.5;color:var(--co-muted)}
    .og-checkout .co-empty{display:grid;justify-items:center;text-align:center;gap:8px;padding:24px 6px;color:var(--co-muted)}
    .og-checkout .co-empty>svg{width:32px;height:32px}
    .og-checkout .co-empty strong{color:var(--co-ink);font-size:14px;font-weight:600}
    .og-checkout .co-continue{display:flex;justify-content:center;align-items:center;gap:6px;color:var(--co-accent);font-size:13px;font-weight:500;min-height:36px;border-radius:9px}
    .og-checkout .co-continue:hover{background:var(--co-chip)}
    .og-checkout .co-continue svg{width:15px;height:15px}
    @media(max-width:700px){
        .og-checkout{margin:8px}
        .og-checkout .co-head,.og-checkout .co-products,.og-checkout .co-summary{padding:13px;border-radius:13px}
        .og-checkout .co-grid{grid-template-columns:minmax(0,1fr);gap:8px}
        .og-checkout .co-head{margin-bottom:8px}
        .og-checkout h1{font-size:21px}
        .og-checkout .co-thumb{flex-basis:64px;width:64px;height:64px}
        .og-checkout .co-remove{flex-basis:36px;width:36px;height:36px}
        .og-checkout .co-total [data-checkout-total]{font-size:20px}
    }
</style>
@endpush

@section('content')
<div class="og-checkout" data-checkout data-pro-checkout="{{ $isProCheckout ? '1' : '0' }}" data-google-pay-test="{{ $googlePayTest ? '1' : '0' }}">
    <header class="co-head">
        <a class="co-back" href="{{ $returnUrl }}"><x-redesign.icon name="chevron-left" /> {{ $isProCheckout ? 'PRO ayarlarına dön' : 'Mağazaya dön' }}</a>
        <div class="co-heading">
            <span class="co-heading-icon" aria-hidden="true"><x-redesign.icon name="shopping-bag" /></span>
            <div>
                <h1>{{ $isProCheckout ? 'PRO ödeme' : 'Ödeme' }}</h1>
                <p class="co-muted">{{ $isProCheckout ? 'Seçtiğin üyelik dönemini ve test tutarını kontrol et.' : 'Sepetindeki ürünleri ve sipariş özetini kontrol et.' }}</p>
            </div>
        </div>
    </header>
    <div class="co-grid" data-checkout-review>
        <section class="co-products" aria-labelledby="co-products">
            <div class="co-section-head">
                <h2 id="co-products">{{ $isProCheckout ? 'Seçilen PRO paketi' : 'Sepetindeki ürünler' }}</h2>
                <span class="co-count" data-checkout-badge>–</span>
            </div>
            <div class="co-list">
                @foreach ($products as $slug => $product)
                    <article class="co-item" data-checkout-row="{{ $slug }}" data-price-cents="{{ isset($product['price']) && is_numeric($product['price']) && (float) $product['price'] >= 0 ? (int) round((float) $product['price'] * 100) : '' }}" hidden>
                        <span class="co-thumb">
                            @if ($image = \App\Models\ShopSetting::imageUrl($product['image'] ?? null, 'products'))
                                <img src="{{ $image }}" alt="" loading="lazy">
                            @else
                                <x-redesign.icon :name="$product['icon']" />
                            @endif
                        </span>
                        <span class="co-info">
                            <a href="{{ $isProCheckout ? route('pro.index') : route('shop.product', ['slug' => $slug]) }}">{{ $product['name'] }}</a>
                            <span class="co-price">@if (isset($product['price']) && is_numeric($product['price']) && (float) $product['price'] >= 0){{ number_format((float) $product['price'], 2, ',', '.') }} ₺@else Fiyat belirlenmedi @endif</span>
                        </span>
                        @unless ($isProCheckout)
                            <button type="button" class="co-remove" data-checkout-remove="{{ $slug }}" aria-label="{{ $product['name'] }} ürününü sepetten çıkar"><x-redesign.icon name="x" /></button>
                        @endunless
                    </article>
                @endforeach
            </div>
            <div class="co-empty" data-checkout-empty hidden>
                <x-redesign.icon name="shopping-bag" />
                <strong>Sepetin şu anda boş</strong>
                <p class="co-muted">Beğendiğin ürünleri mağazadan sepetine ekleyebilirsin.</p>
                <a class="co-continue" href="{{ route('shop') }}">Mağazayı keşfet</a>
            </div>
            <noscript><p class="co-muted">Sepetini görmek için JavaScript'i etkinleştir.</p></noscript>
        </section>
        <section class="co-summary" aria-labelledby="co-summary-title">
            <h2 id="co-summary-title">{{ $isProCheckout ? 'Üyelik özeti' : 'Sipariş özeti' }}</h2>
            <div class="co-line" @if($isProCheckout) hidden @endif><span class="co-muted">Ürün sayısı</span><strong data-checkout-count>–</strong></div>
            @if ($isProCheckout)
                <div class="co-line"><span class="co-muted">Üyelik dönemi</span><strong>{{ \App\Models\ProSubscription::PLANS[$proPlan] }}</strong></div>
            @endif
            <div class="co-line"><span class="co-muted">Ara toplam</span><strong data-checkout-subtotal>–</strong></div>
            @unless ($isProCheckout)
                <div class="co-line"><span class="co-muted">Kargo</span><span class="co-muted">Henüz belirlenmedi</span></div>
            @endunless
            <div class="co-line co-total"><span>{{ $isProCheckout ? 'Üyelik tutarı' : 'Ürün toplamı' }}</span><span data-checkout-total>–</span></div>
            @if ($googlePayTest)
                <h2>Ödeme yöntemi</h2>
                <div class="co-google-pay" data-google-pay-button hidden></div>
                <p class="co-muted" data-google-pay-status role="status">Google Pay test ortamı yükleniyor…</p>
                <p class="co-test-error" data-google-pay-error role="alert" hidden></p>
                <div class="co-availability"><div><strong>Google Pay — Test modu</strong><p>{{ $isProCheckout ? 'Gerçek ödeme alınmaz, PRO üyeliği başlatılmaz veya uzatılmaz. Otomatik yenileme yoktur.' : 'Gerçek ödeme alınmaz. Sipariş oluşturulmaz ve kart bilgileri OgraFi tarafından saklanmaz. Tutar yalnızca ürünlerin test toplamıdır.' }}</p></div></div>
            @else
            <button class="co-pay" type="button" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                Ödeme henüz aktif değil
            </button>
            <div class="co-availability">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5h.01"/></svg>
                <div><strong>Mağaza ön izleme aşamasında</strong><p>Şu anda ücret alınmaz ve sipariş oluşturulmaz.</p></div>
            </div>
            @auth
                @if (auth()->user()->is_admin)
                    <a class="co-continue" href="{{ route('shop.checkout', ['google-pay' => 'test']) }}">Google Pay testini aç</a>
                @endif
            @endauth
            @endif
            <a class="co-continue" href="{{ $returnUrl }}"><x-redesign.icon name="chevron-left" />{{ $isProCheckout ? 'PRO ayarlarına dön' : 'Alışverişe devam et' }}</a>
        </section>
    </div>
    @if ($googlePayTest)
        <section class="co-test-result" data-google-pay-result hidden aria-labelledby="co-test-result-title">
            <span class="co-test-check" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg></span>
            <h2 id="co-test-result-title" tabindex="-1">Google Pay testi tamamlandı</h2>
            <p class="co-muted">{{ $isProCheckout ? 'Google Pay test yanıtı başarıyla alındı. Gerçek ödeme yapılmadı ve PRO üyeliği etkinleştirilmedi.' : 'Google Pay test yanıtı başarıyla alındı. Gerçek ödeme yapılmadı ve sipariş oluşturulmadı.' }}</p>
            <div class="co-test-details">
                <div class="co-line"><span class="co-muted">Ödeme yöntemi</span><strong>Google Pay (Test)</strong></div>
                <div class="co-line" @if($isProCheckout) hidden @endif><span class="co-muted">Ürün sayısı</span><strong data-test-count></strong></div>
                @if ($isProCheckout)
                    <div class="co-line"><span class="co-muted">Paket</span><strong>PRO {{ \App\Models\ProSubscription::PLANS[$proPlan] }}</strong></div>
                @endif
                <div class="co-line co-total"><span>Test tutarı</span><strong data-test-total></strong></div>
            </div>
            <button type="button" class="co-continue" data-test-back>Ödeme ekranına dön</button>
            <a class="co-continue" href="{{ $returnUrl }}">{{ $isProCheckout ? 'PRO ayarlarına dön' : 'Mağazaya dön' }}</a>
        </section>
    @endif
</div>
<script>
(() => {
    const root = document.querySelector('[data-checkout]');
    if (!root) return;
    const key = 'ografi-shop-cart-v1-{{ auth()->id() ?? "guest" }}';
    const rows = Array.from(root.querySelectorAll('[data-checkout-row]'));
    const allowed = new Set(rows.map(row => row.dataset.checkoutRow));
    const format = new Intl.NumberFormat('tr-TR', {minimumFractionDigits:2,maximumFractionDigits:2});
    let cart = new Set();
    const testMode = root.dataset.googlePayTest === '1';
    const proCheckout = root.dataset.proCheckout === '1';
    const googleButton = root.querySelector('[data-google-pay-button]');
    const googleStatus = root.querySelector('[data-google-pay-status]');
    const googleError = root.querySelector('[data-google-pay-error]');
    let client = null, ready = false, inFlight = false, currentTotal = 0, completeTotal = false;
    const base = {apiVersion:2, apiVersionMinor:0};
    const card = {type:'CARD', parameters:{allowedAuthMethods:['PAN_ONLY','CRYPTOGRAM_3DS'], allowedCardNetworks:['VISA','MASTERCARD']}};
    const testCard = {...card, tokenizationSpecification:{type:'PAYMENT_GATEWAY',parameters:{gateway:'example',gatewayMerchantId:'exampleGatewayMerchantId'}}};
    const syncGoogle = () => {
        if (!testMode) return;
        const usable = ready && cart.size > 0 && completeTotal && currentTotal > 0;
        googleButton.hidden = !usable;
        if (ready) googleStatus.textContent = usable ? 'Test kartıyla devam edebilirsin.' : (proCheckout ? 'Geçerli bir PRO paket tutarı gerekli.' : 'Google Pay testi için fiyatı belirlenmiş, toplamı sıfırdan büyük bir sepet gerekli.');
    };
    const showGoogleError = message => { googleError.textContent = message; googleError.hidden = false; };
    function requestTestPayment() {
        if (!ready || inFlight || !completeTotal || currentTotal <= 0 || cart.size === 0) return;
        const cents = currentTotal, count = cart.size;
        inFlight = true;
        googleError.hidden = true;
        root.setAttribute('aria-busy','true');
        root.querySelectorAll('[data-checkout-remove]').forEach(b => b.disabled = true);
        const finish = () => {
            inFlight = false;
            root.removeAttribute('aria-busy');
            root.querySelectorAll('[data-checkout-remove]').forEach(b => b.disabled = false);
        };
        try {
            // Must run directly within the Google Pay button's click gesture.
            client.loadPaymentData({...base,allowedPaymentMethods:[testCard],
                merchantInfo:{merchantName:proCheckout ? 'OgraFi PRO' : 'OgraFi Shop'},
                transactionInfo:{totalPriceStatus:'FINAL',totalPrice:(cents/100).toFixed(2),currencyCode:'TRY',countryCode:'TR'}
            }).then(data => {
                if (!data?.paymentMethodData?.tokenizationData?.token) throw new Error('Test yanıtı eksik.');
                // TEST token is deliberately discarded: no gateway call, charge, order, logging or storage.
                root.querySelector('[data-test-count]').textContent = String(count);
                root.querySelector('[data-test-total]').textContent = format.format(cents/100) + ' ₺';
                root.querySelector('[data-checkout-review]').hidden = true;
                root.querySelector('[data-google-pay-result]').hidden = false;
                root.querySelector('#co-test-result-title').focus();
            }).catch(error => {
                if (error?.statusCode === 'CANCELED') { googleStatus.textContent = 'Google Pay testi iptal edildi. Tekrar deneyebilirsin.'; return; }
                showGoogleError('Google Pay test penceresi tamamlanamadı.' + (error?.statusCode ? ' (' + String(error.statusCode) + ')' : ''));
            }).finally(finish);
        } catch (_) { showGoogleError('Google Pay test penceresi açılamadı.'); finish(); }
    }
    function initGoogle() {
        if (!testMode || !window.google?.payments?.api) return;
        try {
            client = new google.payments.api.PaymentsClient({environment:'TEST'});
            client.isReadyToPay({...base,allowedPaymentMethods:[card]}).then(result => {
                if (!result.result) { googleStatus.textContent = 'Bu tarayıcı veya Google hesabı Google Pay testine hazır değil.'; return; }
                googleButton.appendChild(client.createButton({onClick:requestTestPayment,allowedPaymentMethods:[card],buttonColor:'default',buttonType:'pay',buttonSizeMode:'fill',buttonLocale:'tr'}));
                ready = true;
                syncGoogle();
            }).catch(() => { googleStatus.textContent = 'Google Pay kullanılabilirliği doğrulanamadı.'; });
        } catch (_) { googleStatus.textContent = 'Google Pay test ortamı başlatılamadı.'; }
    }
    function read() {
        if (proCheckout) { cart = new Set(allowed); return; }
        try {
            const saved = JSON.parse(localStorage.getItem(key) || '[]');
            cart = new Set(Array.isArray(saved) ? saved.filter(slug => allowed.has(slug)) : []);
        } catch (_) { cart = new Set(); }
    }
    function render() {
        let total = 0, complete = true;
        rows.forEach(row => {
            const selected = cart.has(row.dataset.checkoutRow);
            row.hidden = !selected;
            if (!selected) return;
            const price = row.dataset.priceCents;
            if (price === '' || !Number.isSafeInteger(Number(price))) complete = false;
            else total += Number(price);
        });
        root.querySelector('[data-checkout-empty]').hidden = cart.size !== 0;
        root.querySelector('[data-checkout-count]').textContent = String(cart.size);
        root.querySelector('[data-checkout-badge]').textContent = proCheckout ? '1 paket' : cart.size + ' ürün';
        root.querySelector('[data-checkout-subtotal]').textContent = complete ? format.format(total / 100) + ' ₺' : 'Belirlenmedi';
        root.querySelector('[data-checkout-total]').textContent = complete ? format.format(total / 100) + ' ₺' : 'Belirlenmedi';
        currentTotal = total;
        completeTotal = complete && Number.isSafeInteger(total);
        syncGoogle();
    }
    root.querySelectorAll('[data-checkout-remove]').forEach(button => button.addEventListener('click', () => {
        read();
        cart.delete(button.dataset.checkoutRemove);
        try { localStorage.setItem(key, JSON.stringify([...cart])); }
        catch (_) { window.ografiToast?.error('Sepet kaydedilemedi.'); return; }
        render();
        window.ografiToast?.success('Ürün sepetten çıkarıldı.');
    }));
    window.addEventListener('pageshow', () => { read(); render(); });
    window.addEventListener('storage', event => { if (event.key === key || event.key === null) { read(); render(); } });
    read(); render();
    if (testMode) {
        root.querySelector('[data-test-back]').addEventListener('click', () => {
            root.querySelector('[data-google-pay-result]').hidden = true;
            root.querySelector('[data-checkout-review]').hidden = false;
            read(); render();
        });
        if (window.google?.payments?.api) initGoogle();
        else {
            const script = document.createElement('script');
            script.src = 'https://pay.google.com/gp/p/js/pay.js';
            script.async = true;
            script.onload = initGoogle;
            script.onerror = () => { googleStatus.textContent = 'Google Pay dosyası yüklenemedi. Bağlantıyı kontrol edip sayfayı yenile.'; };
            document.head.appendChild(script);
        }
    }
})();
</script>
@endsection
