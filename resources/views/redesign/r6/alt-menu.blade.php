{{-- Telefonun alt menüsü (dtf.ru gibi beş eşit hücre) ve yazma düğmesi. Form sayfaları, tasarımdaki gibi, yazma düğmesini
     @section('r6-fab-yok', '1') ile kapatır. Oturum açıkken son hücrede kullanıcının fotoğrafı durur; dokununca dtf'deki gibi
     tam ekran hesap sayfası açılır (redesign.js, "hesap sayfası"; betik yoksa bağlantı profile gider). --}}
@php($r6Me = auth()->user())
@if ($r6Me && ! $__env->hasSection('r6-fab-yok'))
    <a class="fab" href="{{ route('posts.create') }}" data-post-composer-trigger aria-label="Yeni yazı"><x-redesign.icon name="pencil" /></a>
@endif
<nav class="alt-menu" aria-label="Ana gezinme">
    <a href="{{ route('posts.index') }}" @class(['aktif' => request()->routeIs('posts.index', 'legacy.home')]) aria-label="Ana sayfa"><x-redesign.icon name="house" /></a>
    <a href="{{ route('channels.index') }}" @class(['aktif' => request()->routeIs('channels.*', 'tags.*', 'members.index')]) aria-label="Keşfet"><x-redesign.icon name="search" /></a>
    <a href="{{ $r6Me ? route('notifications.index') : route('login') }}" @class(['aktif' => request()->routeIs('notifications.*')]) aria-label="Bildirimler">
        <x-redesign.icon name="bell" />
        @if ($r6Me && ($unreadNotificationCount ?? 0) > 0)<i class="nokta" data-notification-dot></i>@endif
    </a>
    <a href="{{ $r6Me ? route('messenger.index') : route('login') }}" @class(['aktif' => request()->routeIs('messenger.*')]) aria-label="Mesajlar"><x-redesign.icon name="messages-square" /></a>
    @if ($r6Me)
        <a href="{{ route('profiles.show', $r6Me->username ?: $r6Me->id) }}" @class(['ben-h', 'aktif' => request()->routeIs('profiles.*', 'settings.*')]) aria-label="Hesap" aria-haspopup="dialog" aria-controls="r6HesapSayfa" aria-expanded="false" data-r6-hesap-ac><x-redesign.avatar :user="$r6Me" :size="28" class="kav" /></a>
    @else
        <a href="{{ route('login') }}" aria-label="Hesap menüsü" aria-haspopup="dialog" aria-controls="r6HesapSayfa" aria-expanded="false" data-r6-hesap-ac><x-redesign.icon name="user-round" /></a>
    @endif
</nav>

    <div class="hesap-s" id="r6HesapSayfa" role="dialog" aria-modal="true" aria-label="Hesap" hidden>
        <div class="hesap-s-ust">
            <button type="button" class="idug" data-r6-hesap-kapa aria-label="Geri"><x-redesign.icon name="chevron-left" /></button>
            <a class="logo" href="{{ route('posts.index') }}" aria-label="{{ $brandName }} ana sayfa"><img src="{{ $brandLogoUrl ?? asset('assets/img/meta/logo.svg') }}" alt="" width="27" height="27"><span>{{ $brandName }}</span></a>
        </div>
        <div class="hesap-s-ic">
            @if ($r6Me)
            <a class="kim" href="{{ route('profiles.show', $r6Me->username ?: $r6Me->id) }}">
                <x-redesign.avatar :user="$r6Me" :size="50" class="kav" />
                <span><b>{{ $r6Me->displayName() }}</b>@if ($r6Me->publicUsername())<small>{{ '@'.$r6Me->publicUsername() }}</small>@endif</span>
            </a>
            @else
            <a class="kim" href="{{ route('login') }}"><span class="kav" style="display:grid;place-items:center;border-radius:50%;background:var(--chip);color:var(--ink);flex:none"><x-redesign.icon name="user-round" /></span><span><b>Giriş ve kayıt</b></span></a>
            @endif
            <nav class="nav" aria-label="Hesap">
                @if ($r6Me)
                <a href="{{ route('notifications.index') }}"><x-redesign.icon name="bell" /><span>Bildirimler</span>@if (($unreadNotificationCount ?? 0) > 0)<span class="say">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>@endif</a>
                <a href="{{ route('favorites.index') }}"><x-redesign.icon name="bookmark" /><span>Favorilerim</span></a>
                <a href="{{ route('subscriptions.index') }}"><x-redesign.icon name="users" /><span>Abonelikler</span></a>
                <a href="{{ route('tasks.index') }}"><x-redesign.icon name="list-checks" /><span>Görevler</span></a>
                <a href="{{ route('advertisements.index') }}"><x-redesign.icon name="megaphone" /><span>Reklam yöneticisi</span></a>
                <a href="{{ route('settings.section', 'tasarim') }}"><x-redesign.icon name="palette" /><span>Tasarım</span></a>
                <a href="{{ route('settings.edit') }}"><x-redesign.icon name="settings" /><span>Ayarlar</span></a>
                <a href="{{ route('settings.section', 'pro') }}"><x-redesign.icon name="crown" /><span>Pro abonelik</span></a>
                @if ($r6Me->is_admin)
                    <a href="{{ url('/admin') }}"><x-redesign.icon name="shield" /><span>Yönetim paneli</span></a>
                @endif
                @else
                    <a href="{{ route('pro.index') }}"><x-redesign.icon name="crown" /><span>Pro abonelik</span></a>
                @endif
                <button type="button" class="tema" data-r6-tema aria-pressed="false"><x-redesign.icon name="moon" /><span>Koyu tema</span><i class="anahtar"></i></button>
            </nav>
            @include('r6._bolumler')
            @if ($r6Me)
            <form class="cikis-f" action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="cikis"><x-redesign.icon name="log-out" /><span>Çıkış yap</span></button>
            </form>
            @endif
        </div>
    </div>
