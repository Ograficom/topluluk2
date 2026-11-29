@php
    $dockRefractionMap = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100" preserveAspectRatio="none">
    <defs>
        <linearGradient id="x">
            <stop stop-color="#fc0000"/>
            <stop offset=".11" stop-color="#e00000"/>
            <stop offset=".27" stop-color="#800000"/>
            <stop offset=".73" stop-color="#800000"/>
            <stop offset=".89" stop-color="#200000"/>
            <stop offset="1" stop-color="#040000"/>
        </linearGradient>
        <linearGradient id="y" x2="0%" y2="100%">
            <stop stop-color="#00ff00"/>
            <stop offset=".14" stop-color="#00de00"/>
            <stop offset=".35" stop-color="#008000"/>
            <stop offset=".65" stop-color="#008000"/>
            <stop offset=".86" stop-color="#002200"/>
            <stop offset="1" stop-color="#000000"/>
        </linearGradient>
    </defs>
    <rect width="100" height="100" fill="url(#x)"/>
    <rect width="100" height="100" fill="url(#y)" style="mix-blend-mode:screen"/>
</svg>
SVG;
@endphp

<section class="mobmenu" data-scroll-menu>
    <svg class="mobmenu__optics" width="0" height="0" aria-hidden="true" focusable="false">
        <defs>
            <filter id="ografi-dock-refraction" x="0%" y="0%" width="100%" height="100%" color-interpolation-filters="sRGB">
                <feGaussianBlur in="SourceGraphic" stdDeviation="1.2" edgeMode="duplicate" result="softBackdrop"/>
                <feImage href="data:image/svg+xml,{{ rawurlencode($dockRefractionMap) }}" preserveAspectRatio="none" result="refractionMap"/>
                <feDisplacementMap in="softBackdrop" in2="refractionMap" scale="18" xChannelSelector="R" yChannelSelector="G"/>
            </filter>
        </defs>
    </svg>
    <nav class="mobmenu__content" aria-label="Ana gezinme">
        <span class="mobmenu__lens" aria-hidden="true"></span>
        <span class="mobmenu__droplet" aria-hidden="true"></span>
        <a class="mobmenu__link {{ request()->routeIs('posts.index') ? 'is-active' : '' }}" data-dock-tab="home" href="{{ route('posts.index') }}" @if (request()->routeIs('posts.index')) aria-current="page" @endif>
            <x-repost-icon name="home" size="20" /><span>Ana sayfa</span>
        </a>
        <button class="mobmenu__link" type="button" data-dock-tab="menu" data-side-panel-open="mobileAside" aria-controls="mobileAside" aria-expanded="false" aria-haspopup="dialog" title="Gezinme">
            <x-repost-icon name="compass" size="20" /><span>Gezinme</span>
        </button>
        <a class="mobmenu__link {{ request()->routeIs('channels.*') ? 'is-active' : '' }}" data-dock-tab="channels" href="{{ route('channels.index') }}" @if (request()->routeIs('channels.index')) aria-current="page" @elseif (request()->routeIs('channels.*')) aria-current="location" @endif>
            <x-repost-icon name="channels" size="20" /><span>Kanallar</span>
        </a>
    </nav>
</section>
