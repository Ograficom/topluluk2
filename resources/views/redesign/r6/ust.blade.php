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
                        <a class="kim" href="{{ route('profiles.show', $notificationUser->username ?: $notificationUser->id) }}">
                            <span class="ben"><x-redesign.avatar :user="$notificationUser" :size="40" /></span>
                            <div><b>{{ $notificationUser->displayName() }}</b><span>Profilini gör</span></div>
                        </a>
                        <a href="{{ route('profiles.show', $notificationUser->username ?: $notificationUser->id) }}"><x-redesign.icon name="circle-user" />Profilim</a>
                        <a href="{{ route('favorites.index') }}"><x-redesign.icon name="bookmark" />Favorilerim @if ($favoriteCount)<span class="say-m">{{ $favoriteCount }}</span>@endif</a>
                        <a href="{{ route('subscriptions.index') }}"><x-redesign.icon name="users" />Abonelikler</a>
                        <a href="{{ route('tasks.index') }}"><x-redesign.icon name="list-checks" />Görevler</a>
                        <a href="{{ route('advertisements.index') }}"><x-redesign.icon name="megaphone" />Reklam yöneticisi</a>
                        <a href="{{ route('settings.edit') }}"><x-redesign.icon name="settings" />Ayarlar</a>
                        @if ($notificationUser->is_admin)
                            <a href="{{ url('/admin') }}"><x-redesign.icon name="shield" />Yönetim paneli</a>
                        @endif
                        <hr>
                        <button type="button" class="tema" data-r6-tema aria-pressed="false"><x-redesign.icon name="moon" />Koyu tema<i class="anahtar"></i></button>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="kirmizi"><x-redesign.icon name="log-out" />Çıkış yap</button>
                        </form>
                    </div>
                </span>
            @else
                <button type="button" class="idug" data-r6-tema aria-label="Koyu temayı aç ya da kapat"><x-redesign.icon name="moon" /></button>
                <a class="giris-d" href="{{ route('login') }}">Giriş yap</a>
                <a class="giris-d m" href="{{ route('register') }}">Hesap oluştur</a>
            @endauth
        </div>
        @unless ($r6Home)
            <a class="geri-m" href="{{ route('posts.index') }}" aria-label="Geri" onclick="if (history.length > 1 && document.referrer.startsWith(location.origin)) { history.back(); return false; }"><x-redesign.icon name="arrow-left" /></a>
        @endunless
        <a class="mob ac-p" href="https://play.google.com/store/apps/details?id=com.ografi.twa" target="_blank" rel="noopener noreferrer" aria-label="Google Play mağazasında aç" style="background:transparent;border:0;box-shadow:none;padding:0;min-width:36px;justify-content:center"><svg viewBox="0 0 48 48" width="26" height="26" aria-hidden="true" style="display:block;flex:none;width:26px;height:26px"><path fill="#4285F4" d="M5 4.5 27 24 5 43.5A5 5 0 0 1 3 39V9a5 5 0 0 1 2-4.5Z"/><path fill="#34A853" d="M5 4.5a5 5 0 0 1 5.5-.8L35 17.5 27 24Z"/><path fill="#FBBC04" d="m35 17.5 8.5 4.8a2 2 0 0 1 0 3.4L35 30.5 27 24Z"/><path fill="#EA4335" d="M5 43.5 27 24l8 6.5-24.5 13.8a5 5 0 0 1-5.5-.8Z"/></svg></a>
    </div>
</header>
