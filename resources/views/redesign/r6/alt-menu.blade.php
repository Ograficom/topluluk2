{{-- Telefonun alt menüsü (dtf.ru gibi beş eşit hücre) ve yazma düğmesi. Form sayfaları, tasarımdaki gibi, yazma düğmesini
     @section('r6-fab-yok', '1') ile kapatır. --}}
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
    <a href="{{ $r6Me ? route('profiles.show', $r6Me->username ?: $r6Me->id) : route('login') }}" @class(['aktif' => request()->routeIs('profiles.*', 'settings.*')]) aria-label="Profil"><x-redesign.icon name="user-round" /></a>
</nav>
