{{-- Üst çubuk: 60 px, logo · (tanıtım ya da geri) · ara, Yaz, bildirimler, hesap. Telefonda ortada logo, sağda "Aç". --}}
@php
    $r6Home = request()->routeIs('posts.index', 'legacy.home') && ! request()->filled('q');
    $r6ReviewOn = false && \Illuminate\Support\Facades\Route::has('year-review.2026') && (\App\Support\NewYearMode::settings(\App\Models\SiteSetting::current())['review_enabled'] ?? false) && \App\Support\NewYearMode::active(\App\Support\NewYearMode::settings(\App\Models\SiteSetting::current()));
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
                <a class="geri-d r6-header-back" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('posts.index') }}" aria-label="Geri" onclick="if (history.length > 1 && document.referrer.startsWith(location.origin)) { history.back(); return false; }">
                    <x-redesign.header-back-icon />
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
                        <a href="{{ route('posts.drafts') }}"><x-redesign.icon name="notebook-pen" />Taslaklarım</a>
                        <a href="{{ route('author-statistics.index') }}"><x-redesign.icon name="chart-column" />İstatistiklerim</a>
                        <a href="{{ route('collaborations.index') }}"><x-redesign.icon name="users" />Ortak gönderiler</a>
                        <a href="{{ route('subscriptions.index') }}"><x-redesign.icon name="users" />Abonelikler</a>
                        <a href="{{ route('tasks.index') }}"><x-redesign.icon name="list-checks" />Görevler</a>
                        <a href="{{ route('collection.index') }}"><x-redesign.icon name="award" />Koleksiyon</a>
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
            <a class="geri-m r6-header-back" href="{{ route('posts.index') }}" aria-label="Geri" onclick="if (history.length > 1 && document.referrer.startsWith(location.origin)) { history.back(); return false; }"><x-redesign.header-back-icon /></a>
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
#r6Hesap .kim{box-shadow:none;margin:0 0 6px;padding:8px 10px;border-radius:14px;background:transparent;cursor:pointer;transition:background-color .15s ease}
@@media (hover:hover){#r6Hesap .kim:hover{background:var(--chip)}}
#r6Hesap .kim:active{background:var(--cip-ust,var(--chip))}
#r6Hesap .kim:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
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
</style>


@auth
<script>
(() => {
    const button = document.getElementById('r6PushEnable');
    const status = document.getElementById('r6PushStatus');
    if (!button || !status) return;
    const badge = button.querySelector('.say-m');
    const row = button.closest('.r6-push-row');
    let noticeTimer;
    const show = (message) => {
        status.hidden = true;
        clearTimeout(noticeTimer);
        let popup = document.getElementById('r6MenuPushNotice');
        if (!popup) {
            popup = document.createElement('div');
            popup.id = 'r6MenuPushNotice';
            popup.setAttribute('role', 'alert');
            Object.assign(popup.style, {position:'fixed',top:'calc(76px + env(safe-area-inset-top, 0px))',right:'16px',width:'min(360px, calc(100vw - 32px))',boxSizing:'border-box',zIndex:'2147483647',display:'flex',alignItems:'flex-start',gap:'12px',padding:'16px',borderRadius:'16px',background:'var(--paper, #fff)',color:'var(--ink, #222)',border:'1px solid var(--line, #e5e7eb)',boxShadow:'0 8px 30px rgba(0,0,0,.15)'});
            const icon = document.createElement('span');
            icon.style.cssText = 'flex:none;color:#d97706;display:grid;place-items:center;width:32px;height:32px;background:rgba(217,119,6,.1);border-radius:50%';
            icon.innerHTML = '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v3"/></svg>';
            const body = document.createElement('div');
            body.style.cssText = 'flex:1;min-width:0;font-size:13px;line-height:1.5';
            const title = document.createElement('strong');
            title.textContent = 'Bildirim izni';
            title.style.cssText = 'display:block;font-size:14px;margin-bottom:3px';
            const detail = document.createElement('div');
            detail.dataset.menuPushMessage = 'true';
            body.append(title, detail);
            const close = document.createElement('button');
            close.type = 'button';
            close.setAttribute('aria-label','Kapat');
            close.textContent = '×';
            close.style.cssText = 'border:0;background:transparent;color:inherit;font-size:22px;line-height:24px;padding:0 4px;cursor:pointer;flex:none';
            close.addEventListener('click', () => { clearTimeout(noticeTimer); popup.remove(); });
            popup.append(icon, body, close);
            const dialog = document.querySelector('dialog[open]');
            (dialog || document.body).append(popup);
        }
        popup.querySelector('[data-menu-push-message]').textContent = message;
        noticeTimer = setTimeout(() => popup.remove(), 6500);
    };
    const storageKey = 'ografi-push-enabled:' + button.dataset.user;
    const refresh = () => {
        const enabled = 'Notification' in window && Notification.permission === 'granted';
        button.hidden = false;
        if (row) row.hidden = false;
        if (button.disabled) return;
        badge.textContent = enabled ? 'Yenile' : 'Aç';
        if (!enabled) {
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
            show('Bildirim izni engelli. Tarayıcı veya cihaz ayarlarından izin ver.');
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
            button.hidden = false;
            if (row) row.hidden = false;
            badge.textContent = 'Yenile';
            show('Bu cihaz bildirim sunucusuna kaydedildi.');
            try { await registration.showNotification('Ografi', {body:'Bildirimler artık bu cihazda açık.',icon:'/pwa/icon/192',tag:'ografi-push-enabled'}); } catch (_) {}
        } catch (error) {
            badge.textContent = 'Aç';
            show(error.message || 'Bildirimler etkinleştirilemedi.');
        } finally { button.disabled = false; }
    });
})();
</script>
@endauth

<script>
(() => {
    const refresh = () => {
        const links = document.querySelectorAll('a.r6-account-switch, a.r6-mobile-switch');
        if (!links.length) return;
        fetch('/accounts/avatar', {credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'}})
            .then(response => response.ok ? response.json() : null)
            .then(data => {
                if (!data || typeof data.avatar !== 'string' || !data.avatar) return;
                links.forEach(link => {
                    const image = new Image();
                    image.alt = '';
                    image.width = 32;
                    image.height = 32;
                    image.style.cssText = 'display:block;width:32px;height:32px;object-fit:cover;border-radius:50%';
                    image.onload = () => {
                        link.replaceChildren(image);
                        const accountId = Number(data.account_id);
                        if (!Number.isSafeInteger(accountId) || accountId <= 0) return;
                        link.addEventListener('click', event => {
                            event.preventDefault();
                            if (link.dataset.switching === '1') return;
                            const token = document.querySelector('meta[name="csrf-token"]')?.content;
                            if (!token) { window.location.assign(link.href); return; }
                            link.dataset.switching = '1';
                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.action = '/accounts/switch';
                            form.hidden = true;
                            for (const [name, value] of [['_token', token], ['account_id', String(accountId)]]) {
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = name;
                                input.value = value;
                                form.append(input);
                            }
                            document.body.append(form);
                            link.setAttribute('aria-busy', 'true');
                            link.setAttribute('aria-disabled', 'true');
                            link.title = 'Hesaba geçiliyor…';
                            const spinner = document.createElement('span');
                            spinner.className = 'r6-switch-spinner';
                            spinner.setAttribute('aria-hidden', 'true');
                            link.append(spinner);
                            requestAnimationFrame(() => requestAnimationFrame(() => form.submit()));
                        });
                    };
                    image.src = data.avatar;
                });
            }).catch(() => {});
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', refresh, {once:true});
    else refresh();
})();
</script>

<style>
a.r6-account-switch,a.r6-mobile-switch{cursor:pointer;transition:transform .14s ease,box-shadow .14s ease; -webkit-tap-highlight-color:transparent}
a.r6-account-switch img,a.r6-mobile-switch img{transition:opacity .14s ease}
a.r6-account-switch:active,a.r6-mobile-switch:active{transform:scale(.88)}
a.r6-account-switch:focus-visible,a.r6-mobile-switch:focus-visible{outline:2px solid var(--accent,#1769ed);outline-offset:3px}
a.r6-account-switch:hover,a.r6-mobile-switch:hover{box-shadow:0 0 0 3px var(--chip,#eee)}
a.r6-account-switch[data-switching="1"],a.r6-mobile-switch[data-switching="1"]{cursor:progress;pointer-events:none;box-shadow:0 0 0 2px var(--accent,#1769ed)}
a[data-switching="1"] img{opacity:.35}
.r6-switch-spinner{grid-area:1/1;width:18px;height:18px;border:2px solid transparent;border-top-color:var(--accent,#1769ed);border-right-color:var(--accent,#1769ed);border-radius:50%;animation:r6-switch-spin .65s linear infinite;pointer-events:none}
a[data-switching="1"] img{grid-area:1/1}
@@keyframes r6-switch-spin{to{transform:rotate(360deg)}}
@@media(prefers-reduced-motion:reduce){a.r6-account-switch,a.r6-mobile-switch{transition:none}.r6-switch-spinner{animation-duration:1.5s}}
</style>
