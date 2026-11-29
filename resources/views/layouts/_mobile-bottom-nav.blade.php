<section class="mobmenu" data-scroll-menu>
    <nav class="mobmenu__content" aria-label="Ana gezinme">
        <span class="mobmenu__lens" aria-hidden="true"></span>
        <a class="mobmenu__link {{ request()->routeIs('posts.index') ? 'is-active' : '' }}" href="{{ route('posts.index') }}" @if (request()->routeIs('posts.index')) aria-current="page" @endif>
            <x-repost-icon name="home" size="20" /><span>Ana sayfa</span>
        </a>
        <button class="mobmenu__link" type="button" data-side-panel-open="mobileAside" aria-controls="mobileAside" aria-expanded="false" aria-haspopup="dialog" title="Gezinme">
            <x-repost-icon name="compass" size="20" /><span>Gezinme</span>
        </button>
        <a class="mobmenu__link {{ request()->routeIs('channels.*') ? 'is-active' : '' }}" href="{{ route('channels.index') }}" @if (request()->routeIs('channels.index')) aria-current="page" @elseif (request()->routeIs('channels.*')) aria-current="location" @endif>
            <x-repost-icon name="channels" size="20" /><span>Kanallar</span>
        </a>
    </nav>
</section>
