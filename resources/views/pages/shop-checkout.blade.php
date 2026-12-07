@extends('layouts.app')

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', 'Ödeme | Shop')
@section('robots', 'noindex,nofollow')

@push('head')
<style>
    .og-checkout{--co-card:var(--card,#fff);--co-ink:var(--ink,#17191c);--co-muted:var(--muted,#61666c);--co-line:var(--line,#e5e7eb);--co-chip:var(--chip,#f2f3f5);--co-accent:var(--accent,#0b5dd7);color:var(--co-ink);min-width:0;font-size:14px;line-height:1.5}
    .og-checkout *{box-sizing:border-box}
    .og-checkout [hidden]{display:none!important}
    .og-checkout h1,.og-checkout h2,.og-checkout p{margin:0}
    .og-checkout a{text-decoration:none}
    .og-checkout :is(a,button):focus-visible{outline:2px solid var(--co-accent);outline-offset:3px}
    .og-checkout .co-cart-card{background:var(--co-card);border-radius:16px;min-width:0;overflow:hidden}.og-checkout .co-head{padding:18px 20px 16px}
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
    .og-checkout .co-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:10px;align-items:start}
    .og-checkout .co-products{padding:0 20px 18px;min-width:0}.og-checkout .co-summary{background:var(--co-card);border-radius:16px;padding:16px;min-width:0;width:100%;max-width:none;justify-self:stretch}.og-checkout .co-products .co-section-head{padding-top:14px;border-top:1px solid var(--co-line)}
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
        .og-checkout .co-cart-card,.og-checkout .co-summary{border-radius:13px}.og-checkout .co-head{padding:13px}.og-checkout .co-products{padding:0 13px 13px}.og-checkout .co-summary{padding:13px;width:100%}
        .og-checkout .co-grid{grid-template-columns:minmax(0,1fr);gap:8px}
        .og-checkout h1{font-size:21px}
        .og-checkout .co-thumb{flex-basis:64px;width:64px;height:64px}
        .og-checkout .co-remove{flex-basis:36px;width:36px;height:36px}
        .og-checkout .co-total [data-checkout-total]{font-size:20px}
    }
</style>
@endpush

@section('content')
<div class="og-checkout" data-checkout>
    <div class="co-grid">
        <div class="co-cart-card">
    <header class="co-head">
        <a class="co-back" href="{{ route('shop') }}"><x-redesign.icon name="chevron-left" /> Mağazaya dön</a>
        <div class="co-heading">
            <span class="co-heading-icon" aria-hidden="true"><x-redesign.icon name="shopping-bag" /></span>
            <div>
                <h1>Ödeme</h1>
                <p class="co-muted">Sepetindeki ürünleri ve sipariş özetini kontrol et.</p>
            </div>
        </div>
    </header>
        <section class="co-products" aria-labelledby="co-products">
            <div class="co-section-head">
                <h2 id="co-products">Sepetindeki ürünler</h2>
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
                            <a href="{{ route('shop.product', ['slug' => $slug]) }}">{{ $product['name'] }}</a>
                            <span class="co-price">@if (isset($product['price']) && is_numeric($product['price']) && (float) $product['price'] >= 0){{ number_format((float) $product['price'], 2, ',', '.') }} ₺@else Fiyat belirlenmedi @endif</span>
                        </span>
                        <button type="button" class="co-remove" data-checkout-remove="{{ $slug }}" aria-label="{{ $product['name'] }} ürününü sepetten çıkar"><x-redesign.icon name="x" /></button>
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
        </div>
        <section class="co-summary" aria-labelledby="co-summary-title">
            <h2 id="co-summary-title">Sipariş özeti</h2>
            <div class="co-line"><span class="co-muted">Ürün sayısı</span><strong data-checkout-count>–</strong></div>
            <div class="co-line"><span class="co-muted">Ara toplam</span><strong data-checkout-subtotal>–</strong></div>
            <div class="co-line"><span class="co-muted">Kargo</span><span class="co-muted">Henüz belirlenmedi</span></div>
            <div class="co-line co-total"><span>Ürün toplamı</span><span data-checkout-total>–</span></div>
            <button class="co-pay" type="button" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                Ödeme henüz aktif değil
            </button>
            <div class="co-availability">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5h.01"/></svg>
                <div><strong>Mağaza ön izleme aşamasında</strong><p>Şu anda ücret alınmaz ve sipariş oluşturulmaz.</p></div>
            </div>
            <a class="co-continue" href="{{ route('shop') }}"><x-redesign.icon name="chevron-left" />Alışverişe devam et</a>
        </section>
    </div>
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
    function read() {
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
        root.querySelector('[data-checkout-badge]').textContent = cart.size + ' ürün';
        root.querySelector('[data-checkout-subtotal]').textContent = complete ? format.format(total / 100) + ' ₺' : 'Belirlenmedi';
        root.querySelector('[data-checkout-total]').textContent = complete ? format.format(total / 100) + ' ₺' : 'Belirlenmedi';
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

})();
</script>
@endsection
