@extends('layouts.app')

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', 'Ödeme | Shop')
@section('robots', 'noindex,nofollow')

@push('head')
<style>
    .og-checkout{--co-card:var(--card,#fff);--co-ink:var(--ink,#17191c);--co-muted:var(--muted,#61666c);--co-line:var(--line,#e5e7eb);--co-chip:var(--chip,#f2f3f5);--co-accent:var(--accent,#0b5dd7);background:var(--co-card);color:var(--co-ink);border-radius:var(--r-card,24px);padding:20px;min-width:0;font-size:14px}
    .og-checkout *{box-sizing:border-box}
    .og-checkout [hidden]{display:none!important}
    .og-checkout h1,.og-checkout h2,.og-checkout p{margin:0}
    .og-checkout h1{font-size:24px;line-height:1.3}
    .og-checkout h2{font-size:16px;font-weight:600}
    .og-checkout .co-back{display:inline-flex;align-items:center;gap:6px;color:var(--co-muted);text-decoration:none;margin-bottom:12px;font-size:13px}
    .og-checkout .co-back svg{width:17px;height:17px}
    .og-checkout .co-grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:20px;margin-top:20px;align-items:start}
    .og-checkout .co-list{display:grid;gap:0}
    .og-checkout .co-item{display:flex;gap:10px;align-items:center;padding:12px 0;border-bottom:1px solid var(--co-line)}
    .og-checkout .co-thumb{flex:0 0 62px;width:62px;height:62px;display:grid;place-items:center;background:var(--co-chip);border-radius:10px;overflow:hidden}
    .og-checkout .co-thumb img{width:100%;height:100%;object-fit:contain}
    .og-checkout .co-thumb svg{width:25px;height:25px}
    .og-checkout .co-info{flex:1;min-width:0;display:grid;gap:4px}
    .og-checkout .co-info a{color:inherit;text-decoration:none;font-weight:600;overflow-wrap:anywhere}
    .og-checkout .co-muted{color:var(--co-muted);font-size:13px;line-height:1.5}
    .og-checkout .co-remove{display:grid;place-items:center;width:32px;height:32px;border:0;border-radius:8px;background:var(--co-chip);color:var(--co-ink);cursor:pointer}
    .og-checkout .co-remove svg{width:16px;height:16px}
    .og-checkout .co-summary{display:grid;gap:12px;border:1px solid var(--co-line);border-radius:14px;padding:15px}
    .og-checkout .co-line{display:flex;justify-content:space-between;gap:8px;align-items:center}
    .og-checkout .co-total{border-top:1px solid var(--co-line);padding-top:12px;font-size:16px;font-weight:650}
    .og-checkout .co-pay{width:100%;min-height:42px;border:0;border-radius:10px;background:var(--co-chip);color:var(--co-muted);font:inherit;font-weight:600;cursor:not-allowed}
    .og-checkout .co-empty{padding:20px 0;color:var(--co-muted)}
    .og-checkout .co-continue{color:var(--co-accent);font-weight:600;text-decoration:none}
    @media(max-width:700px){.og-checkout{margin:8px;padding:14px;border-radius:18px}.og-checkout .co-grid{grid-template-columns:minmax(0,1fr);gap:16px;margin-top:16px}.og-checkout h1{font-size:22px}}
</style>
@endpush

@section('content')
<div class="og-checkout" data-checkout>
    <a class="co-back" href="{{ route('shop') }}"><x-redesign.icon name="chevron-left" /> Mağazaya dön</a>
    <h1>Ödeme</h1>
    <p class="co-muted">Sepetindeki ürünleri ve sipariş özetini kontrol et.</p>
    <div class="co-grid">
        <section aria-labelledby="co-products">
            <h2 id="co-products">Sepetindeki ürünler</h2>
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
                            <span class="co-muted">@if (isset($product['price']) && is_numeric($product['price']) && (float) $product['price'] >= 0){{ number_format((float) $product['price'], 2, ',', '.') }} ₺@else Fiyat belirlenmedi @endif</span>
                        </span>
                        <button type="button" class="co-remove" data-checkout-remove="{{ $slug }}" aria-label="{{ $product['name'] }} ürününü sepetten çıkar"><x-redesign.icon name="x" /></button>
                    </article>
                @endforeach
            </div>
            <div class="co-empty" data-checkout-empty hidden>Sepetin boş. <a class="co-continue" href="{{ route('shop') }}">Alışverişe devam et</a>.</div>
            <noscript><p class="co-muted">Sepetini görmek için JavaScript'i etkinleştir.</p></noscript>
        </section>
        <section class="co-summary" aria-labelledby="co-summary-title">
            <h2 id="co-summary-title">Sipariş özeti</h2>
            <div class="co-line"><span class="co-muted">Ürün sayısı</span><strong data-checkout-count>–</strong></div>
            <div class="co-line"><span class="co-muted">Ara toplam</span><strong data-checkout-subtotal>–</strong></div>
            <div class="co-line"><span class="co-muted">Kargo</span><span class="co-muted">Henüz belirlenmedi</span></div>
            <div class="co-line co-total"><span>Ürün toplamı</span><span data-checkout-total>–</span></div>
            <button class="co-pay" type="button" disabled>Ödeme henüz aktif değil</button>
            <p class="co-muted">Satış ve ödeme altyapısı henüz etkinleştirilmedi. Bu sayfadan ücret alınmaz veya sipariş oluşturulmaz.</p>
            <a class="co-continue" href="{{ route('shop') }}">Alışverişe devam et</a>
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
    const format = new Intl.NumberFormat('tr-TR', {style:'currency',currency:'TRY'});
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
        root.querySelector('[data-checkout-subtotal]').textContent = complete ? format.format(total / 100) : 'Belirlenmedi';
        root.querySelector('[data-checkout-total]').textContent = complete ? format.format(total / 100) : 'Belirlenmedi';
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
