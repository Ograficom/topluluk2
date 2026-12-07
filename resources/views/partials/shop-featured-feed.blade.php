@php
    $featuredShopProducts = request()->attributes->get('shop.featured.products');
    if ($featuredShopProducts === null) {
        $featuredShopProducts = \App\Models\ShopSetting::featuredProductsForDisplay();
        request()->attributes->set('shop.featured.products', $featuredShopProducts);
    }
@endphp
@if (count($featuredShopProducts))
    @once
        <style>
            .shop-feed-featured { padding:18px; min-width:0; background:var(--card,#fff); border-radius:var(--r-card,24px); }
            .shop-feed-featured header { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:12px }
            .shop-feed-featured h2 { font-size:17px; font-weight:650; margin:0 }
            .shop-feed-featured header a { font-size:13px; color:var(--accent,#0b5dd7) }
            .shop-feed-featured .sf-track { display:grid; grid-auto-flow:column; grid-auto-columns:calc((100% - 20px)/3); gap:10px; overflow-x:auto; scroll-snap-type:x mandatory; scrollbar-width:thin; padding-bottom:4px }
            .shop-feed-featured .sf-item { display:grid; align-content:start; gap:6px; min-width:0; padding:8px; border:1px solid var(--line,#e5e7eb); border-radius:12px; color:inherit; text-decoration:none; scroll-snap-align:start }
            .shop-feed-featured .sf-image { display:grid; place-items:center; aspect-ratio:4/3; background:var(--chip,#f2f3f5); border-radius:8px; overflow:hidden; color:var(--muted,#666) }
            .shop-feed-featured .sf-image img { width:100%; height:100%; object-fit:contain }
            .shop-feed-featured .sf-image svg { width:40px; height:40px }
            .shop-feed-featured .sf-name { font-size:14px; font-weight:600; overflow-wrap:anywhere }
            .shop-feed-featured .sf-price { font-size:12px; color:var(--muted,#666) }
            @media(max-width:700px) { .shop-feed-featured { padding:12px } .shop-feed-featured .sf-track { grid-auto-columns:calc((100% - 8px)/2); gap:8px } }
        </style>
    @endonce
    <section class="kart card shop-feed-featured" aria-label="Öne çıkan ürünler">
        <header><h2>Öne çıkan ürünler</h2><a href="{{ route('shop') }}">Shop'a git</a></header>
        <div class="sf-track">
            @foreach ($featuredShopProducts as $featuredSlug => $featuredProduct)
                <a class="sf-item" href="{{ route('shop.product', ['slug' => $featuredSlug]) }}">
                    <span class="sf-image" aria-hidden="true">
                        @if ($image = \App\Models\ShopSetting::imageUrl($featuredProduct['image'] ?? null, 'products'))
                            <img src="{{ $image }}" alt="" loading="lazy">
                        @else
                            <x-redesign.icon :name="$featuredProduct['icon']" />
                        @endif
                    </span>
                    <span class="sf-name">{{ $featuredProduct['name'] }}</span>
                    <span class="sf-price">@if (isset($featuredProduct['price'])){{ number_format((float) $featuredProduct['price'], 2, ',', '.') }} ₺@else Fiyat belirlenmedi @endif</span>
                </a>
            @endforeach
        </div>
    </section>
@endif
