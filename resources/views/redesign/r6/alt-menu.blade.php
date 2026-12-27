{{-- Telefonun alt menüsü (dtf.ru gibi eşit hücreler) ve yazma düğmesi. Form sayfaları, tasarımdaki gibi, yazma düğmesini
     @section('r6-fab-yok', '1') ile kapatır. Oturum açıkken son hücrede kullanıcının fotoğrafı durur; dokununca dtf'deki gibi
     tam ekran hesap sayfası açılır (redesign.js, "hesap sayfası"; betik yoksa bağlantı profile gider). --}}
@php($r6Me = auth()->user())
@if ($r6Me && ! $__env->hasSection('r6-fab-yok'))
    <a class="fab" href="{{ route('posts.create') }}" data-post-composer-trigger aria-label="Yeni yazı"><x-redesign.icon name="pencil" /></a>
@endif
@if ($__env->hasSection('r6-shop-alt-menu'))
{{-- Shop sayfalarında (Enes, 2026-12-08, 13:39 "header değilde sub menüye eklesen"; 14:06 "Favori iconu orada olmasın ...
     favoriye eklenince profil resminde nokta belirsin favoriler profilde dursun ... tam ortada ana sayfa iconu yer alsın"):
     sepet (çekmece, public/assets/redesign/shop.js), tam ortada ana sayfa, Shop profilim. Yeni favori eklenince fotoğrafta
     nokta çıkar ve fotoğraf profilin Favoriler sekmesine gider; sekme açılınca nokta kalkar. Shop'a dönüş her Shop sayfasının
     üstündeki bağlantıda. Telefonda Shop'un üst satırı bunun yerine gizlenir. --}}
<nav class="alt-menu shp-alt-menu" aria-label="Shop gezinme">
    <button type="button" data-shop-tool="cart" aria-haspopup="dialog" aria-label="Sepetim">@include('pages.shop._ikon', ['ad' => 'sepet'])<i class="shp-alt-sayi" data-shop-cart-count hidden>0</i></button>
    <a href="{{ route('posts.index') }}" aria-label="Ana sayfa"><x-redesign.icon name="house" /></a>
    @if ($r6Me)
        <a href="{{ route('shop.profile') }}" @class(['ben-h', 'aktif' => request()->routeIs('shop.profile', 'shop.orders.*')]) aria-label="Shop profilim" data-shop-profil-link data-profil-url="{{ route('shop.profile') }}" data-favori-url="{{ route('shop.profile', ['bolum' => 'favoriler']) }}"><x-redesign.avatar :user="$r6Me" :size="28" class="kav" /><i class="nokta" data-shop-favori-nokta hidden></i></a>
    @else
        <a href="{{ route('login') }}" aria-label="Giriş yap"><x-redesign.icon name="user-round" /></a>
    @endif
</nav>
@else
<nav class="alt-menu" aria-label="Ana gezinme" style="grid-template-columns:repeat(6,1fr)">
    <a href="{{ route('posts.index') }}" @class(['aktif' => request()->routeIs('posts.index', 'legacy.home')]) aria-label="Ana sayfa"><x-redesign.icon name="house" /></a>
    <a href="{{ route('channels.index') }}" @class(['aktif' => request()->routeIs('channels.*', 'tags.*', 'members.index')]) aria-label="Keşfet"><x-redesign.icon name="search" /></a>
    <a href="{{ route('reels.index') }}" @class(['aktif' => request()->routeIs('reels.index')]) aria-label="Reels"><x-redesign.icon name="square-play" /></a>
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
@endif

    <div class="hesap-s" id="r6HesapSayfa" role="dialog" aria-modal="true" aria-label="Hesap" hidden>
        <div class="hesap-s-ust">
            <button type="button" class="idug" data-r6-hesap-kapa aria-label="Geri"><x-redesign.icon name="chevron-left" /></button>
            <a class="logo" href="{{ route('posts.index') }}" aria-label="{{ $brandName }} ana sayfa"><img src="{{ $brandLogoUrl ?? asset('assets/img/meta/logo.svg') }}" alt="" width="27" height="27"><span>{{ $brandName }}</span></a>
        </div>
        <div class="hesap-s-ic">
            @if ($r6Me)
            <div class="r6-mobile-account-card">
            
            <a class="kim" href="{{ route('profiles.show', $r6Me->username ?: $r6Me->id) }}">
                <x-redesign.avatar :user="$r6Me" :size="50" class="kav" />
                <span><b>{{ $r6Me->displayName() }}</b>@if ($r6Me->publicUsername())<small>{{ '@'.$r6Me->publicUsername() }}</small>@endif</span>
            </a>
            <a class="r6-mobile-switch" href="{{ route('accounts.login') }}" aria-label="Hesaplar" title="Hesaplar"><x-redesign.icon name="users" /></a>
            @else
            <a class="kim" href="{{ route('login') }}"><span class="kav" style="display:grid;place-items:center;border-radius:50%;background:var(--chip);color:var(--ink);flex:none"><x-redesign.icon name="user-round" /></span><span><b>Giriş ve kayıt</b></span></a>
            @endif
            <nav class="nav" aria-label="Hesap">
                @if ($r6Me)
                <button type="button" id="r6MobilePush" class="r6-mobile-push" aria-label="Cihaz bildirimlerini aç"><x-redesign.icon name="bell" /><span>Bildirimler</span><span class="r6-mobile-push-label">Aç</span></button>
                <p id="r6MobilePushStatus" role="status" hidden></p>
                <a href="{{ route('favorites.index') }}"><x-redesign.icon name="bookmark" /><span>Favorilerim</span></a>
                <a href="{{ route('posts.drafts') }}"><x-redesign.icon name="notebook-pen" /><span>Taslaklarım</span></a>
                <a href="{{ route('author-statistics.index') }}"><x-redesign.icon name="chart-column" /><span>İstatistiklerim</span></a>
                <a href="{{ route('subscriptions.index') }}"><x-redesign.icon name="users" /><span>Abonelikler</span></a>
                <a href="{{ route('tasks.index') }}"><x-redesign.icon name="list-checks" /><span>Görevler</span></a>
                <a href="{{ route('collection.index') }}"><x-redesign.icon name="award" /><span>Koleksiyon</span></a>
                <a href="{{ route('advertisements.index') }}"><x-redesign.icon name="megaphone" /><span>Reklam yöneticisi</span></a>
                <a href="{{ route('settings.section', 'tasarim') }}"><x-redesign.icon name="palette" /><span>Tasarım</span></a>
                <a href="{{ route('settings.edit') }}"><x-redesign.icon name="settings" /><span>Ayarlar</span></a>
                <a href="{{ route('settings.section', 'pro') }}"><x-redesign.icon name="crown" /><span>Pro abonelik</span></a>
                @if ($r6Me->is_admin)
                    <a href="{{ url('/admin') }}"><x-redesign.icon name="shield" /><span>Yönetim paneli</span></a>
                @endif
                @else
                    <a href="{{ route('pro.index') }}"><x-redesign.icon name="crown" /><span>Pro Avantajları</span></a>
                @endif
                <button type="button" class="tema" data-r6-tema aria-pressed="false"><x-redesign.icon name="moon" /><span>Koyu tema</span><i class="anahtar"></i></button>
            </nav>
            @include('r6._bolumler')
            @if ($r6Me)
            <form class="cikis-f" action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="cikis"><x-redesign.icon name="log-out" /><span>Çıkış yap</span></button>
            </form>
            </div>
            @endif
        </div>
    </div>

<style>
@media (max-width:700px){
#r6HesapSayfa .hesap-s-ic{padding:12px 16px calc(88px + env(safe-area-inset-bottom,0px));background:var(--card)}
#r6HesapSayfa .r6-mobile-account-card{box-sizing:border-box;width:100%;max-width:none;margin:0;padding:0;border:0;border-radius:0;background:transparent;box-shadow:none}
#r6HesapSayfa .r6-mobile-account-title{display:flex;align-items:center;justify-content:space-between;padding:0 2px 6px;font-size:15px;color:var(--ink)}
#r6HesapSayfa .r6-mobile-account-title>a{display:grid;place-items:center;width:32px;height:32px;border-radius:50%;background:var(--chip);color:var(--ink)}
#r6HesapSayfa .r6-mobile-account-title svg{width:19px;height:19px}
#r6HesapSayfa .r6-mobile-account-card .kim{padding:8px 10px 18px;gap:14px}
#r6HesapSayfa .r6-mobile-account-card .kim .kav{width:50px;height:50px;flex:0 0 50px}
#r6HesapSayfa .r6-mobile-account-card .kim b{font-size:17px;line-height:26px}
#r6HesapSayfa .r6-mobile-account-card .kim small{font-size:15px;line-height:22px}
#r6HesapSayfa .r6-mobile-account-card .nav{display:flex;flex-direction:column;gap:0}
#r6HesapSayfa .r6-mobile-account-card .nav a,#r6HesapSayfa .r6-mobile-account-card .nav .tema,#r6HesapSayfa .r6-mobile-account-card .cikis{box-sizing:border-box;min-height:50px;height:auto;padding:10px 10px;gap:14px;font-size:17px;line-height:26px;border-radius:12px}
#r6HesapSayfa .r6-mobile-account-card .nav svg,#r6HesapSayfa .r6-mobile-account-card .cikis svg{width:22px;height:22px;flex:0 0 22px;color:var(--ink)}
#r6HesapSayfa .r6-mobile-account-card .cikis-f{margin:18px 0 0}
#r6HesapSayfa .r6-mobile-account-card{position:relative}
#r6HesapSayfa .r6-mobile-account-card .kim{padding-right:44px;margin-bottom:8px}
#r6HesapSayfa .r6-mobile-switch{position:absolute;right:2px;top:12px;display:grid;place-items:center;width:32px;height:32px;border-radius:50%;background:var(--chip);color:var(--ink)}
#r6HesapSayfa .r6-mobile-switch svg{width:19px;height:19px}
#r6HesapSayfa .r6-mobile-push{display:flex;align-items:center;gap:14px;width:100%;min-height:50px;padding:10px 10px;border-radius:12px;font-size:17px;text-align:left;color:var(--ink)}
#r6HesapSayfa .r6-mobile-push[hidden],#r6MobilePushStatus[hidden]{display:none!important}
#r6HesapSayfa .r6-mobile-push-label{margin-left:auto;border-radius:20px;background:var(--chip);font-size:12px;padding:4px 12px}
#r6MobilePushStatus{font-size:12px;color:var(--muted);padding:4px 5px}
}
</style>

@if ($r6Me)
<script>
(() => {
    const mobile = document.getElementById('r6MobilePush');
    const desktop = document.getElementById('r6PushEnable');
    const desktopStatus = document.getElementById('r6PushStatus');
    const status = document.getElementById('r6MobilePushStatus');
    if (!mobile || !desktop || !status) return;
    const sync = () => {
        mobile.hidden = 'Notification' in window && Notification.permission === 'granted';
        mobile.disabled = desktop.disabled;
        if (mobile.hidden) status.hidden = true;
    };
    mobile.addEventListener('click', () => { desktop.click(); sync(); });
    new MutationObserver(sync).observe(desktop,{attributes:true,attributeFilter:['hidden','disabled']});
    if (desktopStatus) new MutationObserver(() => {
        status.textContent = desktopStatus.textContent;
        status.hidden = desktopStatus.hidden || mobile.hidden;
    }).observe(desktopStatus,{attributes:true,childList:true,subtree:true,characterData:true});
    window.addEventListener('focus',sync);
    document.addEventListener('visibilitychange',sync);
    if (navigator.permissions && navigator.permissions.query) navigator.permissions.query({name:'notifications'}).then(p => p.addEventListener('change',sync)).catch(() => {});
    sync();
})();
</script>
@endif
