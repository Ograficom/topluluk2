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
            .shop-feed-featured header .sf-shop-link { display:inline-flex; align-items:center; justify-content:center; gap:5px; min-height:28px; padding:0 10px; border-radius:999px; background:var(--chip,#f2f2f2); color:var(--ink,#17191c); font-size:13px; font-weight:500; line-height:1; white-space:nowrap; text-decoration:none; flex:none }
            .shop-feed-featured header .sf-shop-link svg { width:16px; height:16px; flex:none }
            .shop-feed-featured header .sf-shop-link:focus-visible { outline:2px solid var(--accent,#0b5dd7); outline-offset:2px }
            @media(hover:hover) { .shop-feed-featured header .sf-shop-link:hover { color:var(--accent,#0b5dd7) } }
            .shop-feed-featured .sf-track { display:grid; gap:4px; min-width:0 }
            .shop-feed-featured .sf-item { display:grid; grid-template-columns:44px minmax(0,1fr) auto; align-items:center; gap:12px; min-width:0; min-height:66px; padding:8px 0; border-radius:9px; color:inherit; text-decoration:none }
            .shop-feed-featured .sf-image { display:grid; place-items:center; width:44px; height:44px; background:var(--chip,#f2f3f5); border-radius:10px; overflow:hidden; color:var(--muted,#666) }
            .shop-feed-featured .sf-image img { width:100%; height:100%; object-fit:cover }
            .shop-feed-featured .sf-image svg { width:24px; height:24px }
            .shop-feed-featured .sf-info { display:grid; gap:2px; min-width:0 }
            .shop-feed-featured .sf-name { font-size:14px; line-height:1.35; font-weight:600; overflow-wrap:anywhere }
            .shop-feed-featured .sf-category,.shop-feed-featured .sf-price { font-size:12px; line-height:1.35; color:var(--muted,#666) }
            .shop-feed-featured .sf-price { text-align:right; max-width:130px; overflow-wrap:anywhere }
            .shop-feed-featured .sf-item:focus-visible { outline:2px solid var(--accent,#0b5dd7); outline-offset:2px }
            @media(hover:hover) { .shop-feed-featured .sf-item:hover .sf-name { color:var(--accent,#0b5dd7) } }
            @media(max-width:700px) { .shop-feed-featured { padding:12px } .shop-feed-featured header { margin-bottom:8px } .shop-feed-featured .sf-item { grid-template-columns:40px minmax(0,1fr) auto; gap:9px; min-height:60px; padding:6px 0 } .shop-feed-featured .sf-image { width:40px; height:40px; border-radius:9px } .shop-feed-featured .sf-name { font-size:13px } .shop-feed-featured .sf-category,.shop-feed-featured .sf-price { font-size:11px } .shop-feed-featured .sf-price { max-width:85px } }
        </style>
    @endonce
    <section class="kart card shop-feed-featured" aria-label="Öne çıkan ürünler">
        <header><h2>Öne çıkan ürünler</h2><a class="sf-shop-link" href="{{ route('shop') }}"><x-redesign.icon name="shopping-bag" />Dükkan</a></header>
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
                    <span class="sf-info">
                        <span class="sf-name">{{ $featuredProduct['name'] }}</span>
                        <span class="sf-category">{{ config('shop.categories.'.$featuredProduct['category'].'.0', $featuredProduct['category']) }}</span>
                    </span>
                    <span class="sf-price">@if (isset($featuredProduct['price'])){{ number_format((float) $featuredProduct['price'], 2, ',', '.') }} ₺@else Fiyat belirlenmedi @endif</span>
                </a>
            @endforeach
        </div>
    </section>
@endif
