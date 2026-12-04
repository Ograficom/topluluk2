{{-- Üst çubuk: 60 px, logo · (tanıtım ya da geri) · ara, Yaz, bildirimler, hesap. Telefonda ortada logo, sağda "Aç". --}}
@php
    $r6Home = request()->routeIs('posts.index', 'legacy.home');
    $r6ReviewOn = \Illuminate\Support\Facades\Route::has('year-review.2026') && (\App\Support\NewYearMode::settings(\App\Models\SiteSetting::current())['review_enabled'] ?? false);
    $r6Logo = $brandLogoUrl ?? asset('assets/img/meta/logo.svg');
@endphp
<header class="ust">
    <div class="ust-ic">
        <a href="{{ route('posts.index') }}" class="logo" aria-label="{{ $brandName }} ana sayfa">
            <img src="{{ $r6Logo }}" alt="" width="27" height="27" @class(['logo-icon', 'logo-icon--custom' => $brandLogoUrl]) onerror="this.onerror=null;this.src='{{ asset('assets/img/meta/logo.svg') }}';"><span class="logo-text">{{ $brandName }}</span>
        </a>
        <div class="ust-orta">
            @if ($r6Home)
                <span></span>
            @else
                <a class="geri-d" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('posts.index') }}" aria-label="Geri" onclick="if (history.length > 1 && document.referrer.startsWith(location.origin)) { history.back(); return false; }">
                    <x-redesign.icon name="arrow-left" />
                </a>
            @endif
            @if ($r6ReviewOn)
                <a class="tanitim" href="{{ route('year-review.2026') }}"><span class="ti"><x-redesign.icon name="sparkles" /></span>2026’da neler yaptık?</a>
            @endif
        </div>
        <div class="sagu">
            <button class="idug" type="button" data-r6-ara aria-label="Ara" aria-haspopup="dialog" aria-controls="r6Ara"><x-redesign.icon name="search" /></button>
            @auth
                @php
                    $notificationUser = auth()->user();
                    $visibleNotifications = \App\Http\Controllers\NotificationController::visibleFilter($notificationUser);
                    $headerNotifications = $notificationUser->notifications()->where($visibleNotifications)->latest()->limit(30)->get();
                    $unreadNotificationCount = $notificationUser->unreadNotifications()->where($visibleNotifications)->count();
                    $favoriteCount = $notificationUser->bookmarks()->count();
                @endphp
                <a class="yaz" href="{{ route('posts.create') }}" data-post-composer-trigger><x-redesign.icon name="square-pen" />Yaz</a>
                <span class="bild-k">
                    <button class="idug" id="notificationMenuButton" type="button" aria-expanded="false" aria-haspopup="menu" aria-controls="notificationMenu"
                        aria-label="{{ $unreadNotificationCount ? 'Bildirimler, '.$unreadNotificationCount.' okunmamış' : 'Bildirimler' }}"
                        @if ($notificationUser->hasVerifiedEmail()) data-notification-feed="{{ route('notifications.feed') }}" @endif data-notification-user-id="{{ $notificationUser->id }}">
                        <x-redesign.icon name="bell" />
                        <i class="nokta" data-notification-dot @if ($unreadNotificationCount === 0) hidden @endif></i>
                    </button>
                    <div class="notification-dropdown">
                        <div class="notification-menu" id="notificationMenu" role="menu" aria-labelledby="notificationDrawerTitle">
                            <div class="notification-menu__head">
                                <strong id="notificationDrawerTitle">Bildirimler</strong>
                                <div class="notification-menu__actions">
                                    {{-- dtf gibi: başlığın yanında "⋯" menüsü; kapatma düğmesi yalnız telefonun tam ekran panelinde görünür. --}}
                                    <span class="acilir">
                                        <button type="button" class="idug bild-sec" data-r6-ac="r6BildirimMenu" aria-expanded="false" aria-haspopup="menu" aria-controls="r6BildirimMenu" aria-label="Bildirim seçenekleri"><x-redesign.icon name="ellipsis" /></button>
                                        <span class="menu-k" id="r6BildirimMenu" role="menu" hidden>
                                            <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button type="submit"><x-redesign.icon name="check-check" />Tümünü okundu say</button></form>
                                            <a href="{{ route('notifications.index') }}"><x-redesign.icon name="bell" />Tüm bildirimler</a>
                                            <a href="{{ route('settings.section', 'bildirimler') }}"><x-redesign.icon name="settings" />Bildirim ayarları</a>
                                        </span>
                                    </span>
                                    <button type="button" class="idug notification-drawer-close" data-notification-drawer-close aria-label="Bildirimleri kapat"><x-redesign.icon name="x" /></button>
                                </div>
                            </div>
                            <div class="notification-menu__list">
                                @include('layouts._notification-items', ['headerNotifications' => $headerNotifications])
                            </div>
                            <p data-notification-error class="notification-menu__error" role="alert" hidden></p>
                        </div>
                    </div>
                </span>
                <span class="ben-k">
                    <button class="ben" id="desktopUserMenuButton" type="button" data-r6-ac="r6Hesap" aria-expanded="false" aria-haspopup="menu" aria-controls="r6Hesap" aria-label="Hesap menüsü">
                        <x-redesign.avatar :user="$notificationUser" :size="40" />
                    </button>
                    <div class="menu-k" id="r6Hesap" role="menu" hidden>
                        <div class="r6-account-title">Profilim<a class="r6-account-switch" href="{{ route('accounts.login') }}" title="Hesaplar" aria-label="Hesaplar"><x-redesign.icon name="users" /></a></div>

                        <a class="kim" href="{{ route('profiles.show', $notificationUser->username ?: $notificationUser->id) }}">
                            <span class="ben"><x-redesign.avatar :user="$notificationUser" :size="50" /></span>
                            <div><b>{{ $notificationUser->displayName() }}</b><span>{{ $notificationUser->username ? '@'.$notificationUser->username : '@id'.$notificationUser->id }}</span></div>
                        </a>
                        <div class="r6-push-row"><button type="button" id="r6PushEnable" data-user="{{ $notificationUser->id }}" data-vapid="{{ config('webpush.public_key') }}" data-url="{{ route('notifications.push-subscriptions.store') }}" aria-label="Cihaz bildirimlerini aç"><x-redesign.icon name="bell" /><span>Bildirimler</span><span class="say-m">Aç</span></button></div>
                        <p id="r6PushStatus" role="status" hidden></p>
                        <a href="{{ route('favorites.index') }}"><x-redesign.icon name="bookmark" />Favorilerim @if ($favoriteCount)<span class="say-m">{{ $favoriteCount }}</span>@endif</a>
                        <a href="{{ route('subscriptions.index') }}"><x-redesign.icon name="users" />Abonelikler</a>
                        <a href="{{ route('tasks.index') }}"><x-redesign.icon name="list-checks" />Görevler</a>
                        <a href="{{ route('advertisements.index') }}"><x-redesign.icon name="megaphone" />Reklam yöneticisi</a>
                        <a href="{{ route('settings.edit') }}"><x-redesign.icon name="settings" />Ayarlar</a>
                        @if ($notificationUser->is_admin)
                            <a href="{{ url('/admin') }}"><x-redesign.icon name="shield" />Yönetim paneli</a>
                        @endif
                        <button type="button" class="tema" data-r6-tema aria-pressed="false"><x-redesign.icon name="moon" />Koyu tema<i class="anahtar"></i></button>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="kirmizi"><x-redesign.icon name="log-out" />Çıkış yap</button>
                        </form>
                    </div>
                </span>
            @else
                <button type="button" class="idug" data-r6-tema aria-label="Koyu temayı aç ya da kapat"><x-redesign.icon name="moon" /></button>
                <a class="giris-d m r6-header-login" href="{{ route('login') }}" style="gap:7px"><x-redesign.icon name="log-in" style="width:18px;height:18px;flex:none" /><span>Giriş yap</span></a>
            @endauth
        </div>
        @unless ($r6Home)
            <a class="geri-m" href="{{ route('posts.index') }}" aria-label="Geri" onclick="if (history.length > 1 && document.referrer.startsWith(location.origin)) { history.back(); return false; }"><x-redesign.icon name="arrow-left" /></a>
        @endunless
        <a class="mob ac-p" href="https://play.google.com/store/apps/details?id=com.ografi.twa" target="_blank" rel="noopener noreferrer" aria-label="Google Play mağazasından yükle" style="gap:6px"><svg viewBox="0 0 48 48" width="18" height="18" aria-hidden="true" style="display:block;flex:none;width:18px;height:18px"><path fill="#4285F4" d="M5 4.5 27 24 5 43.5A5 5 0 0 1 3 39V9a5 5 0 0 1 2-4.5Z"/><path fill="#34A853" d="M5 4.5a5 5 0 0 1 5.5-.8L35 17.5 27 24Z"/><path fill="#FBBC04" d="m35 17.5 8.5 4.8a2 2 0 0 1 0 3.4L35 30.5 27 24Z"/><path fill="#EA4335" d="M5 43.5 27 24l8 6.5-24.5 13.8a5 5 0 0 1-5.5-.8Z"/></svg>Yükle</a>
    </div>
</header>

<style>
#r6Hesap{width:338px;max-width:calc(100vw - 16px);max-height:calc(100dvh - 80px);overflow-y:auto;overscroll-behavior:contain;box-sizing:border-box;padding:16px 16px 12px;border-radius:28px;background:var(--card);color:var(--ink);box-shadow:0 4px 18px #00000012,0 0 0 1px var(--line)}
#r6Hesap .r6-account-title{display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:16px;font-weight:600;padding:0 2px 12px}
#r6Hesap .r6-account-switch{display:grid;place-items:center;width:32px;height:32px;flex:0 0 32px;border-radius:50%;background:var(--chip);color:var(--ink)}
#r6Hesap .r6-account-switch svg{width:20px;height:20px;color:currentColor}
#r6Hesap :is(a,button){box-sizing:border-box;min-height:54px;height:auto;padding:10px 4px;gap:16px;font-size:17px;line-height:24px;color:var(--ink);border-radius:12px}
#r6Hesap :is(a,button)>svg{width:22px;height:22px;flex:0 0 22px;color:var(--ink)}
#r6Hesap .kim{box-shadow:none;margin:0;padding:8px 2px}
#r6Hesap .kim .ben{width:50px;height:50px;flex:0 0 50px}
#r6Hesap .kim b{font-size:18px;font-weight:600;line-height:24px}
#r6Hesap .kim div{min-width:0;overflow-wrap:anywhere}
#r6Hesap .kim div span{font-size:14px;line-height:20px}
#r6Hesap .say-m{height:auto;padding:4px 12px;line-height:20px;font-size:12px;color:var(--ink)}
#r6Hesap .kirmizi{margin-top:8px}
@media(max-width:700px){#r6Hesap{position:fixed;top:64px;right:8px;left:auto;max-height:calc(100dvh - 144px)}}

#r6Hesap .r6-account-title .r6-account-switch{ text-decoration:none;display:grid;place-items:center;width:32px;height:32px;min-height:32px;padding:0;flex:0 0 32px;border-radius:50%;background:var(--chip);cursor:pointer}
#r6Hesap .r6-push-row[hidden]{display:none!important}
#r6Hesap .r6-push-row{display:flex;align-items:center;gap:8px}
#r6Hesap #r6PushEnable{display:flex;align-items:center;width:100%;min-height:54px;height:auto;padding:10px 4px;gap:16px;flex:1;cursor:pointer}
#r6Hesap #r6PushEnable .say-m{margin-left:auto;flex:none}
#r6Hesap #r6PushEnable[hidden]{display:none!important}
#r6PushStatus{font-size:12px;line-height:1.4;padding:4px 8px;color:var(--muted)}
#r6PushStatus[hidden]{display:none}

#r6PushToastHost{position:fixed;right:18px;bottom:20px;width:min(400px,calc(100vw - 32px));z-index:100000;pointer-events:none}
.r6-push-toast{position:relative;overflow:hidden;display:flex;align-items:flex-start;gap:12px;padding:15px 42px 18px 15px;border:1px solid var(--line,#e5e7eb);border-radius:14px;background:var(--card,#fff);color:var(--ink,#111827);box-shadow:0 5px 20px #00000012;pointer-events:auto;animation:r6PushToastIn .18s ease-out}
.r6-toast-symbol{width:34px;height:34px;flex:0 0 34px;display:grid;place-items:center;border-radius:50%;background:#fff4df;color:#a66b14;font-size:19px;font-weight:600}
.r6-push-toast.success .r6-toast-symbol{background:#e7faf1;color:#079669}
.r6-toast-copy{min-width:0;flex:1}
.r6-toast-copy strong{display:block;font-size:14px;font-weight:600;line-height:21px}
.r6-toast-copy p{margin:3px 0 0;font-size:13px;line-height:19px;color:var(--muted,#667085);overflow-wrap:anywhere}
.r6-toast-close{position:absolute;top:10px;right:9px;width:28px;height:28px;padding:0;border:0;border-radius:50%;display:grid;place-items:center;color:var(--muted,#667085);background:transparent;cursor:pointer}
.r6-toast-close:hover{background:var(--chip,#f1f1f1)}
.r6-toast-progress{position:absolute;bottom:0;left:0;width:100%;height:3px;background:var(--ink,#111827);transform-origin:left;animation:r6PushToastTime 5s linear forwards}
@keyframes r6PushToastTime{to{transform:scaleX(0)}}
@keyframes r6PushToastIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
@media(max-width:700px){#r6PushToastHost{right:16px;bottom:calc(85px + env(safe-area-inset-bottom,0px))}}
@media(prefers-reduced-motion:reduce){.r6-push-toast{animation:none}}
</style>


@auth
<script>
(() => {
    const button = document.getElementById('r6PushEnable');
    const status = document.getElementById('r6PushStatus');
    if (!button || !status) return;
    const badge = button.querySelector('.say-m');
    const row = button.closest('.r6-push-row');
    const show = (message, type = 'warning', title = 'Bildirim izni') => {
        let host = document.getElementById('r6PushToastHost');
        if (!host) {
            host = document.createElement('div');
            host.id = 'r6PushToastHost';
            host.setAttribute('aria-live','polite');
            document.body.appendChild(host);
        }
        host.replaceChildren();
        const toast = document.createElement('div');
        toast.className = 'r6-push-toast ' + type;
        const symbol = document.createElement('span');
        symbol.className = 'r6-toast-symbol';
        symbol.textContent = type === 'success' ? '✓' : '!';
        symbol.setAttribute('aria-hidden','true');
        const copy = document.createElement('div');
        copy.className = 'r6-toast-copy';
        const heading = document.createElement('strong');
        heading.textContent = title;
        const detail = document.createElement('p');
        detail.textContent = message;
        copy.append(heading,detail);
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'r6-toast-close';
        close.setAttribute('aria-label','Kapat');
        close.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>';
        const progress = document.createElement('div');
        progress.className = 'r6-toast-progress';
        toast.append(symbol,copy,close,progress);
        host.append(toast);
        const timer = setTimeout(() => toast.remove(),5000);
        close.addEventListener('click', () => {clearTimeout(timer);toast.remove();});
    };
    const storageKey = 'ografi-push-enabled:' + button.dataset.user;
    const refresh = () => {
        const enabled = 'Notification' in window && Notification.permission === 'granted';
        button.hidden = enabled;
        if (row) row.hidden = enabled;
        status.hidden = true;
        if (!enabled) {
            badge.textContent = 'Aç';
            try { localStorage.removeItem(storageKey); } catch (_) {}
        }
    };
    refresh();
    window.addEventListener('focus', refresh);
    window.addEventListener('pageshow', refresh);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    document.getElementById('desktopUserMenuButton')?.addEventListener('click', refresh);
    document.addEventListener('click', (event) => { if (event.target.closest?.('[data-r6-ac="r6Hesap"]')) refresh(); }, true);
    if (navigator.permissions?.query) navigator.permissions.query({name:'notifications'}).then(permission => permission.addEventListener('change', refresh)).catch(() => {});

    button.addEventListener('click', async () => {
        if (button.disabled) return;
        if (!window.isSecureContext || !('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) {
            show('Bu cihaz web push bildirimlerini desteklemiyor. iPhone’da ana ekrana eklenen uygulamadan açmayı dene.');
            return;
        }
        if (Notification.permission === 'denied') {
            show('Tarayıcı veya cihaz ayarlarından bildirim iznini aç.', 'warning', 'Bildirim izni engelli');
            return;
        }
        button.disabled = true;
        try {
            const permission = Notification.permission === 'granted' ? 'granted' : await Notification.requestPermission();
            if (permission !== 'granted') { show('Bildirim izni verilmedi.'); return; }
            if (!button.dataset.vapid) { show('Push sunucu anahtarları henüz yapılandırılmadı.'); return; }
            badge.textContent = '…';
            await navigator.serviceWorker.register('/sw.js', {scope:'/'});
            const registration = await navigator.serviceWorker.ready;
            const value = button.dataset.vapid;
            const key = Uint8Array.from(atob((value + '='.repeat((4 - value.length % 4) % 4)).replace(/-/g,'+').replace(/_/g,'/')), ch => ch.charCodeAt(0));
            let subscription = await registration.pushManager.getSubscription();
            if (subscription?.options?.applicationServerKey) {
                const previous = new Uint8Array(subscription.options.applicationServerKey);
                if (previous.length !== key.length || previous.some((byte,i) => byte !== key[i])) {
                    await subscription.unsubscribe();
                    subscription = null;
                }
            }
            if (!subscription) subscription = await registration.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:key});
            const response = await fetch(button.dataset.url, {
                method:'POST', credentials:'same-origin',
                headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content || ''},
                body:JSON.stringify({...subscription.toJSON(),enable_notifications:true})
            });
            if (!response.ok) throw new Error('Cihaz sunucuya kaydedilemedi.');
            try { localStorage.setItem(storageKey, subscription.endpoint); } catch (_) {}
            button.hidden = true;
            if (row) row.hidden = true;
            status.hidden = true;
            show('Cihaz bildirimleri etkinleştirildi.', 'success', 'Bildirimler açıldı');
            try { await registration.showNotification('Ografi', {body:'Bildirimler artık bu cihazda açık.',icon:'/assets/img/meta/logo.svg',tag:'ografi-push-enabled'}); } catch (_) {}
        } catch (error) {
            badge.textContent = 'Aç';
            show(error.message || 'Bildirimler etkinleştirilemedi.');
        } finally { button.disabled = false; }
    });
})();
</script>
@endauth
