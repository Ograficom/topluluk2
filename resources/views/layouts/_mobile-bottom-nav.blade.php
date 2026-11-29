@php
    $capsuleMap = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="{width}" height="50" viewBox="0 0 {width} 50" preserveAspectRatio="none">
    <defs>
        <!-- Red and green encode the horizontal and vertical surface normals. -->
        <linearGradient id="horizontal">
            <stop stop-color="#ff0000"/>
            <stop offset="1" stop-color="#010000"/>
        </linearGradient>
        <linearGradient id="vertical" x2="0%" y2="100%">
            <stop stop-color="#00ff00"/>
            <stop offset="1" stop-color="#000100"/>
        </linearGradient>
        <radialGradient id="flatCenter">
            <stop offset=".60" stop-color="#808000"/>
            <stop offset=".80" stop-color="#808000" stop-opacity=".75"/>
            <stop offset="1" stop-color="#808000" stop-opacity="0"/>
        </radialGradient>
        <linearGradient id="straightRim" x2="0%" y2="100%">
            <stop stop-color="#80ff00"/>
            <stop offset=".10" stop-color="#809900"/>
            <stop offset=".20" stop-color="#808000"/>
            <stop offset=".80" stop-color="#808000"/>
            <stop offset=".90" stop-color="#806700"/>
            <stop offset="1" stop-color="#800100"/>
        </linearGradient>
        <g id="cap">
            <circle r="25" fill="url(#horizontal)"/>
            <circle r="25" fill="url(#vertical)" style="mix-blend-mode:screen"/>
            <circle r="25" fill="url(#flatCenter)"/>
        </g>
    </defs>
    <rect width="{width}" height="50" fill="#808000"/>
    <use xlink:href="#cap" x="25" y="25"/>
    <use xlink:href="#cap" x="{rightCap}" y="25"/>
    <rect x="25" width="{straight}" height="50" fill="url(#straightRim)"/>
</svg>
SVG;
    $encodeCapsule = static fn (int $width) => rawurlencode(strtr($capsuleMap, [
        '{width}' => (string) $width,
        '{rightCap}' => (string) ($width - 25),
        '{straight}' => (string) ($width - 50),
    ]));
@endphp

<section class="mobmenu" data-scroll-menu>
    <svg class="mobmenu__optics" width="0" height="0" aria-hidden="true" focusable="false">
        <defs>
            <filter id="ografi-dock-rim" x="0%" y="0%" width="100%" height="100%" color-interpolation-filters="sRGB">
                <feImage href="data:image/svg+xml,{{ $encodeCapsule(260) }}" preserveAspectRatio="none" result="rim"/>
                <feDisplacementMap in="SourceGraphic" in2="rim" scale="16" xChannelSelector="R" yChannelSelector="G"/>
            </filter>
            <filter id="ografi-dock-refraction" x="0%" y="0%" width="100%" height="100%" color-interpolation-filters="sRGB">
                <feGaussianBlur in="SourceGraphic" stdDeviation="1.2" edgeMode="duplicate" result="softBackdrop"/>
                <feImage href="data:image/svg+xml,{{ $encodeCapsule(100) }}" preserveAspectRatio="none" result="refractionMap"/>
                <feDisplacementMap in="softBackdrop" in2="refractionMap" scale="18" xChannelSelector="R" yChannelSelector="G"/>
            </filter>
        </defs>
    </svg>
    <nav class="mobmenu__content" aria-label="Ana gezinme">
        <span class="mobmenu__lens" aria-hidden="true"></span>
        <span class="mobmenu__droplet" aria-hidden="true"></span>
        <a class="mobmenu__link {{ request()->routeIs('posts.index') ? 'is-active' : '' }}" data-dock-tab="home" href="{{ route('posts.index') }}" @if (request()->routeIs('posts.index')) aria-current="page" @endif>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="m3 10 9-7 9 7v11h-6v-7H9v7H3Z"/>
            </svg><span>Ana sayfa</span>
        </a>
        <button class="mobmenu__link" type="button" data-dock-tab="menu" data-side-panel-open="mobileAside" aria-controls="mobileAside" aria-expanded="false" aria-haspopup="dialog" title="Gezinme">
            <x-repost-icon name="compass" size="20" /><span>Gezinme</span>
        </button>
        <a class="mobmenu__link {{ request()->routeIs('channels.*') ? 'is-active' : '' }}" data-dock-tab="channels" href="{{ route('channels.index') }}" @if (request()->routeIs('channels.index')) aria-current="page" @elseif (request()->routeIs('channels.*')) aria-current="location" @endif>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false">
                <rect x="3" y="3" width="7" height="7" rx="1.6"/>
                <rect x="14" y="3" width="7" height="7" rx="1.6"/>
                <rect x="3" y="14" width="7" height="7" rx="1.6"/>
                <rect x="14" y="14" width="7" height="7" rx="1.6"/>
            </svg><span>Kanallar</span>
        </a>
    </nav>
    <button class="mobmenu__search" type="button" data-modal-btn="search" aria-label="Ara" aria-haspopup="dialog" aria-controls="searchModal">
        <span class="mobmenu__lens" aria-hidden="true"></span>
        <x-repost-icon name="search" size="22" />
    </button>
</section>
