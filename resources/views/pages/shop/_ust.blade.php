{{-- Shop'un üst satırı: çanta ve Shop, arama, sepet / favoriler / Shop profilim. Ana sayfada mobil yapışkan başlık olarak da
     çalışır (data-shop-sticky-header). Değişkenler: $h1 (bool), $aktif ('profil' | null). --}}
@php $arama = is_string(request()->query('q')) ? mb_substr(request()->query('q'), 0, 80) : ''; @endphp
<header class="shp-ust" data-shop-sticky-header>
    <a class="shp-logo" href="{{ route('shop') }}">
        <span class="shp-logo-k">@include('pages.shop._ikon', ['ad' => 'shopping-bag'])</span>
        @if ($h1 ?? false)<h1 class="shp-baslik" id="shop-title">Shop</h1>@else<span class="shp-baslik">Shop</span>@endif
    </a>
    <form class="girdi shp-ara" method="GET" action="{{ route('shop') }}" role="search">
        <x-redesign.icon name="search" />
        <input type="search" name="q" value="{{ $arama }}" placeholder="Ürünlerde ara" aria-label="Ürünlerde ara" maxlength="80" enterkeyhint="search">
    </form>
    <div class="shp-araclar" role="group" aria-label="Mağaza işlemleri">
        <button type="button" class="idug shp-arac" data-shop-tool="cart" aria-haspopup="dialog" aria-label="Sepetim">@include('pages.shop._ikon', ['ad' => 'sepet'])<span class="shp-sayi" data-shop-cart-count hidden>0</span></button>
        <button type="button" class="idug shp-arac" data-shop-tool="favorites" aria-haspopup="dialog" aria-label="Favorilerim"><x-redesign.icon name="heart" /><span class="shp-sayi" data-shop-favorite-count hidden>0</span></button>
        <a @class(['idug', 'shp-arac', 'secili' => ($aktif ?? null) === 'profil']) href="{{ auth()->check() ? route('shop.profile') : route('login') }}" aria-label="Shop profilim" title="Shop profilim"><x-redesign.icon name="user-round" /></a>
    </div>
</header>
