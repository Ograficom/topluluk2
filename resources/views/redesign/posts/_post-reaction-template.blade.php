<template data-card-dialog-template="reactions">
    @auth
        @if (auth()->user()->isPro())
            <div data-card-reaction-list data-url="{{ route('posts.reaction-viewers', $post) }}"><p>Yükleniyor…</p></div>
        @else
            <p>Tepki veren kişilerin listesi PRO üyelerine özeldir.</p><a class="r6-card-pro-link" href="{{ route('pro.index') }}">PRO ayrıcalıklarını keşfet</a>
        @endif
    @else
        <p>Tepki verenleri görmek için giriş yap.</p><a href="{{ route('login') }}">Giriş yap</a>
    @endauth
</template>
