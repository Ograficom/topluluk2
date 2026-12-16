{{--
    Yeni tasarım (DTF düzeni): sitenin ortak iskeleti. config/redesign.php açıkken layouts.app yerine bu kullanılır.
    Sayfalar @section('r6', '1') ile yeni tasarıma taşındığını söyler; söylemeyen (henüz taşınmamış) sayfanın içeriği eski
    stil dosyalarıyla, ortadaki geniş sütunda gösterilir. Düzen: @section('r6-duzen', 'genis' | 'tek' | 'tek orta').
    @section('r6-sag-yok', '1') sağ sütunu, @section('r6-fab-yok', '1') telefondaki yazma düğmesini kapatır (form sayfaları);
    @section('r6-sag') sağ sütunun kutularının yerine sayfanın kendi kutularını koyar (r6/sag.blade.php).
--}}
<!DOCTYPE html>
@php
    // Ayarlar > Tasarım: kayıtlı tema (açık, koyu, sistem) ve Pro'nun vurgu rengi.
    $r6Ben = auth()->user();
    $r6TemaKayit = in_array($r6Ben?->theme, ['light', 'dark', 'system'], true) ? $r6Ben->theme : null;
    $r6Vurgu = $r6Ben && $r6Ben->accent && $r6Ben->isPro() ? config('redesign.accents.'.$r6Ben->accent) : null;
    if ($r6Ben && $r6Ben->isPro() && preg_match('/\A#[0-9a-fA-F]{6}\z/', (string) $r6Ben->accent)) {
        $r6Vurgu = ['light' => $r6Ben->accent, 'dark' => $r6Ben->accent];
    }
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-tasarim="yeni" @if ($r6TemaKayit) data-tema-kayit="{{ $r6TemaKayit }}" @endif @if ($r6Vurgu) data-vurgu="{{ $r6Ben->accent }}" @endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @auth
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="r6-gorunus" content="{{ route('settings.appearance.update') }}">
    @endauth
    <meta name="format-detection" content="telephone=no">
    @php
        $pwaSettings = \App\Models\SiteSetting::current();
        $newYearSettings = \App\Support\NewYearMode::settings($pwaSettings);
        $newYearActive = \App\Support\NewYearMode::active($newYearSettings) && ! request()->routeIs('messenger.show');
        $r6Page = $__env->hasSection('r6');
        $r6Layout = trim($__env->yieldContent('r6-duzen'));
        $r6Single = str_starts_with($r6Layout, 'tek');
        $r6Wide = $r6Layout === 'genis' || ! $r6Page;
    @endphp
    <meta name="theme-color" content="{{ $r6TemaKayit === 'dark' ? '#26282B' : '#F7F7F7' }}" id="r6-browser-theme-color">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    @if ($pwaSettings?->pwa_enabled ?? true)
        <link rel="manifest" href="{{ route('pwa.manifest', [], false) }}">
        @php
            $personalIcon = 'classic';
            if (\Illuminate\Support\Facades\Route::has('pwa.personal-icon') && class_exists(\App\Support\PersonalAppIcon::class) && request()->cookie('ografi_app_icon')) {
                try {
                    $personalIcon = \App\Support\PersonalAppIcon::selected(request());
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }
        @endphp
        <link rel="apple-touch-icon" href="{{ $personalIcon === 'classic' ? \App\Http\Controllers\PwaIconController::manifestIcons($pwaSettings)[0]['src'] : route('pwa.personal-icon', ['variant'=>$personalIcon,'size'=>192], false) }}">
    @endif
    @php
        $seoDescription = trim($__env->yieldContent('description', $seoSettings?->seo_default_description ?: 'OgraFi; teknoloji, gündem, yaşam ve ilgi alanlarında yazıların, fikirlerin ve topluluk sohbetlerinin buluştuğu platformdur.'));
        $seoTitle = trim($__env->yieldContent('title', $seoSettings?->seo_default_title ?: $brandName));
        // Blade sections may already contain HTML entities; normalize before escaping the meta attributes.
        $seoDescription = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($seoDescription, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? ''), 160, '');
        $seoTitle = trim(strip_tags(html_entity_decode($seoTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $seoTitle = $seoTitle !== '' ? $seoTitle : $brandName;
        $seoFullTitle = preg_match('/(?<![\\p{L}\\p{N}])'.preg_quote($brandName, '/').'(?![\\p{L}\\p{N}])/iu', $seoTitle)
            ? $seoTitle : $seoTitle.' — '.$brandName;
        $seoCanonical = \App\Support\CanonicalUrl::normalize(trim($__env->yieldContent('canonical')) ?: url()->current());
        $seoImage = trim($__env->yieldContent('seo_image'));
        if ($seoImage === '') {
            // Varsayılan paylaşım görseli /storage sembolik bağına ve APP_URL'e bağlı kalmadan
            // Laravel rotasından mutlak URL ile verilir; boyut bilgisi doğrudan diskten okunur.
            $seoImageDetails = $seoSettings?->shareImageDetails() ?? [];
            $seoImage = $seoSettings?->shareImageUrl()
                ?? ($brandLogoUrl ? url($brandLogoUrl) : asset('assets/img/meta/logo.svg'));
        }
        // Public post previews must be usable by crawlers without JavaScript or cookies.
        $seoPostPreview = request()->routeIs('posts.show') && trim($__env->yieldContent('og_type')) === 'article';
        $seoImageDetails ??= [];
        if ($seoPostPreview && blank($seoImageDetails)) {
            // SVG is not a supported Facebook preview image. Keep the article's real
            // photo first; use our existing raster icon only for an SVG fallback.
            if (blank(trim($__env->yieldContent('seo_image'))) && preg_match('/\.svg(?:\?|$)/i', $seoImage)) {
                $seoImage = asset('assets/img/meta/pwa-icon-512.png');
            }
            $seoImageDetails = \App\Support\SocialPreviewImage::describe($seoImage);
            $seoImage = $seoImageDetails['url'];
        }
        $seoRobotsOverride = trim($__env->yieldContent('robots'));
        $seoKeywords = trim($__env->yieldContent('seo_keywords', $seoSettings?->seo_default_keywords ?? ''));
        $seoNoindex = $seoRobotsOverride === 'noindex,follow'
            || (request()->routeIs('posts.index', 'legacy.home') && $seoSettings && ! ($seoSettings->home_seo_index ?? true))
            || request()->filled('q')
            || request()->filled('sort')
            || request()->filled('period')
            || request()->filled('comments')
            || request()->filled('reply_to')
            || request()->query('tab') === 'comments'
            || request()->routeIs('home.preview')
            || request()->routeIs(
                'login', 'legacy.signin', 'register', 'legacy.signup', 'password.*',
                'posts.create', 'posts.edit', 'posts.reposts.create', 'channels.create', 'channels.edit',
                'settings.*', 'favorites.*', 'messenger.*', 'subscriptions.*',
                'community.following', 'advertisements.*', 'verification.*'
            );
        // Akış/liste sayfaları (ana sayfa, kanal, etiket, profil) yazı görsellerini tam boyutta gösterir.
        // Google Görseller bu görselleri yazı sayfası yerine güçlü ana sayfaya bağlayıp sonuçta
        // "Ografi | Bilgi, Fikir ve Topluluk…" gibi liste başlığını gösteriyordu. Bu sayfalardaki
        // görseller indekslenmez; aynı görseller yazı sayfasından (ve site haritasından) yazının
        // kendi başlığıyla indekslenir.
        $seoNoImageIndex = request()->routeIs('posts.index', 'legacy.home', 'channels.show', 'tags.show', 'profiles.show');
        if (! $seoNoindex && (int) request()->query('page', 1) > 1 && request()->routeIs('posts.index', 'legacy.home', 'channels.show', 'tags.show') && ! str_contains($seoCanonical, '?')) {
            $seoCanonical .= '?page='.max(1, (int) request()->query('page'));
        }
    @endphp
    <title>{{ $seoFullTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    @if (filled($seoKeywords))
        <meta name="keywords" content="{{ $seoKeywords }}">
    @endif
    <meta name="robots" content="{{ ($seoNoindex ? 'noindex,follow' : ($seoRobotsOverride ?: 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1')).($seoNoImageIndex ? ',noimageindex' : '') }}">
    <link rel="canonical" href="{{ $seoCanonical }}">
    <meta property="og:locale" content="tr_TR">
    @if (filled(config('services.facebook.domain_verification')))
        <meta name="facebook-domain-verification" content="{{ config('services.facebook.domain_verification') }}">
    @endif
    @if (filled(config('services.facebook.app_id') ?: \App\Models\SiteSetting::current()?->facebook_client_id))
        <meta property="fb:app_id" content="{{ config('services.facebook.app_id') ?: \App\Models\SiteSetting::current()?->facebook_client_id }}">
    @endif
    <meta property="og:site_name" content="{{ $brandName }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="{{ $seoFullTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoCanonical }}">
    <meta property="og:image" content="{{ $seoImage }}">
    @if (str_starts_with($seoImage, 'https://'))
        <meta property="og:image:secure_url" content="{{ $seoImage }}">
    @endif
    @if (isset($seoImageDetails['type'], $seoImageDetails['width'], $seoImageDetails['height']))
        <meta property="og:image:type" content="{{ $seoImageDetails['type'] }}">
        <meta property="og:image:width" content="{{ $seoImageDetails['width'] }}">
        <meta property="og:image:height" content="{{ $seoImageDetails['height'] }}">
    @endif
    @if (filled(trim($__env->yieldContent('seo_image_alt'))))
        <meta property="og:image:alt" content="{{ trim($__env->yieldContent('seo_image_alt')) }}">
        <meta name="twitter:image:alt" content="{{ trim($__env->yieldContent('seo_image_alt')) }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoFullTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    <link rel="icon" href="{{ ($personalIcon ?? 'classic') !== 'classic' ? route('pwa.personal-icon', ['variant'=>$personalIcon,'size'=>192], false) : ($faviconUrl ?? asset('assets/img/meta/logo.svg')) }}" type="{{ ($personalIcon ?? 'classic') !== 'classic' ? 'image/png' : ($faviconMimeType ?? 'image/svg+xml') }}">
    <link rel="alternate" type="application/rss+xml" title="{{ $brandName }} RSS" href="{{ url('/rss.xml') }}">
    <script>
        (() => {
            const root = document.documentElement;
            const saved = root.dataset.temaKayit; // hesaba kayıtlı tercih (Ayarlar > Tasarım) tarayıcınınkinden önce gelir
            let theme = null;
            if (saved === 'light' || saved === 'dark') {
                theme = saved;
                try { localStorage.setItem('theme', saved); } catch (error) { /* gizli pencere */ }
            } else if (saved === 'system') {
                try { localStorage.removeItem('theme'); } catch (error) { /* gizli pencere */ }
            } else {
                try { theme = localStorage.getItem('theme'); } catch (error) { theme = null; }
            }
            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            root.dataset.theme = theme;
            root.dataset.bsTheme = theme;
            root.style.colorScheme = theme;
            const browserColor = document.getElementById("r6-browser-theme-color");
            const syncBrowserColor = () => browserColor.setAttribute("content", root.dataset.theme === "dark" ? "#26282B" : "#F7F7F7");
            syncBrowserColor();
            new MutationObserver(syncBrowserColor).observe(root, {attributes:true, attributeFilter:["data-theme"]});
        })();
    </script>
    <link rel="preload" href="{{ asset('assets/fonts/Roboto/Roboto.woff2') }}?v=2" as="font" type="font/woff2" crossorigin>
    {{-- Lightbox stili yalnız görsele tıklanınca gerekir; ilk çizimi engellemesin. --}}
    <link rel="stylesheet" href="{{ asset('assets/libs/fancyapp/fancybox.css') }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ asset('assets/libs/fancyapp/fancybox.css') }}"></noscript>
    <link rel="stylesheet" href="{{ asset('assets/libs/fancyapp/carousel.css') }}">
    @unless ($r6Page)
        {{-- Henüz yeni tasarıma taşınmamış sayfa: eski stiller alt katmanda, yeni tasarımın kuralları her zaman üstün. --}}
        <style>
            @import url("{{ asset('assets/css/kit.css') }}?v=20261129-liquid-glass") layer(eski);
            @import url("{{ asset('assets/css/ografi-kit-extensions.css') }}?v=20261124-v1") layer(eski);
            @import url("{{ asset('assets/css/app.css') }}?v=20261202-dock-icon-blue") layer(eski);
            @import url("{{ asset('assets/css/ografi-app-extensions.css') }}?v=20261125-gallery-visible-v2") layer(eski);
            @import url("{{ asset('assets/css/engine.css') }}?v=20261129-liquid-glass") layer(eski);
            @import url("{{ asset('assets/css/ografi-engine-extensions.css') }}?v=20261124-v1") layer(eski);
            @import url("{{ asset('assets/css/ografi-overrides.css') }}?v=20261126-composer-dark-v1") layer(eski);
        </style>
    @endunless
    <link rel="stylesheet" href="{{ asset('assets/css/post-edit-history.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('assets/css/post-quote.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('assets/css/post-panorama.css') }}?v=14">
    <link rel="stylesheet" href="{{ asset('assets/redesign/redesign.css') }}?v={{ @filemtime(public_path('assets/redesign/redesign.css')) }}">
    @if (auth()->check() || ! request()->routeIs('posts.index', 'legacy.home'))
    <link rel="stylesheet" href="{{ asset('assets/redesign/redesign-pages.css') }}?v={{ @filemtime(public_path('assets/redesign/redesign-pages.css')) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/redesign/redesign-overrides.css') }}?v={{ @filemtime(public_path('assets/redesign/redesign-overrides.css')) }}">
    @if ($r6Vurgu)
        <style id="r6-vurgu">html[data-vurgu]{--accent:{{ $r6Vurgu['light'] }};--tab-aktif:{{ $r6Vurgu['light'] }}}html[data-vurgu][data-theme=dark]{--accent:{{ $r6Vurgu['dark'] }};--tab-aktif:{{ $r6Vurgu['dark'] }}}</style>
    @endif
    @auth
        @vite('resources/js/app.js')
    @endauth
    @if ((request()->routeIs('posts.index') && ! request()->filled('q')) || request()->routeIs('profiles.show', 'profiles.legacy', 'channels.show', 'channels.index', 'favorites.index', 'favorites.folders.public'))
        @include('redesign.r6.skeleton')
    @endif
    @include('layouts._ga4')
    @stack('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => 'https://ografi.com/#organization',
            'name' => 'OgraFi',
            'url' => 'https://ografi.com/',
            'description' => $seoSettings?->seo_default_description ?: 'OgraFi; teknoloji, gündem, yaşam ve ilgi alanlarında yazıların, fikirlerin ve topluluk sohbetlerinin buluştuğu platformdur.',
            'telephone' => '+908503059806',
            'logo' => $brandLogoUrl ?? asset('assets/img/meta/logo.svg'),
            'areaServed' => ['@type' => 'Country', 'name' => 'Türkiye'],
            'contactPoint' => [[
                '@type' => 'ContactPoint',
                'telephone' => '+908503059806',
                'contactType' => 'customer service',
                'availableLanguage' => ['Turkish'],
                'areaServed' => 'TR',
            ]],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
    @if (false && $newYearActive) {{-- eski ağır yılbaşı süsleri kapalı; yerine sade kart (_new-year-mini) --}}
        @include('layouts._new-year-styles')
    @endif
    @include('layouts._toast-assets')
    @include('layouts._google-analytics')
</head>
<body @class(['r6', 'eski-sayfa' => ! $r6Page, 'is-messenger-conversation' => request()->routeIs('messenger.show')]) data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
    <a class="r6-icerige-atla" href="#icerik">İçeriğe atla</a>
    @unless ($r6Single)
        @include('r6.header-ad')
    @endunless
    @include('r6.ust', ['r6Single' => $r6Single])

    <div @if (filled(($sidebarPlacement ?? $sidebarAdvertisement)?->html_code) && ($sidebarCreativeWidth = ($sidebarPlacement ?? $sidebarAdvertisement)->creativeDimensions()['width'])) style="--r6-ad-column:{{ max(320, min(1242, $sidebarCreativeWidth + 42)) }}px" @endif @class(['duzen', 'genis' => $r6Wide && ! $r6Single, 'tek' => $r6Single, 'orta' => $r6Layout === 'tek orta'])>
        @unless ($r6Single)
            @include('r6.sol')
        @endunless

        <main @class(['akis', 'eski-icerik' => ! $r6Page]) id="icerik" tabindex="-1">
            @if (session('status'))
                <div class="durum-m" role="status" data-ografi-toast-flash="success"><x-redesign.icon name="circle-check" />{{ session('status') }}</div>
            @endif
            @if (request()->routeIs('posts.index', 'posts.latest', 'legacy.last-posts') && $newYearActive && $newYearSettings['countdown'])
                @include('layouts._new-year-mini')
            @endif
            @yield('content')
        </main>

        @if (! $r6Single && ! $r6Wide && ! $__env->hasSection('r6-sag-yok'))
            @include('r6.sag')
        @endif
    </div>

    @unless (request()->routeIs('messenger.show') || $r6Single)
        @include('r6.alt-menu')
    @endunless

    <div class="ara-p" id="r6Ara" role="dialog" aria-modal="true" aria-label="Ara" aria-hidden="true" data-search-history-scope="{{ auth()->check() ? 'user-'.auth()->id() : 'guest' }}" data-live-search-url="{{ route('search.live') }}">
        <div class="ara-stack">
            <div class="ara-ic">
                <form action="{{ route('posts.index') }}" method="GET" role="search">
                    <label class="girdi">
                        <x-redesign.icon name="search" />
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Yazılarda ara" aria-label="Yazılarda ara" minlength="3" maxlength="100" autocomplete="off" required>
                    </label>
                </form>
            </div>
            <section class="ara-history ara-live" data-live-search hidden aria-label="Canlı arama sonuçları">
                <div class="ara-live-loading" data-live-search-loading role="status" aria-label="Aranıyor" hidden><span class="ara-live-spinner" aria-hidden="true"></span></div>
                <p class="ara-live-message" data-live-search-error role="status" hidden>Sonuçlar yüklenemedi. Tekrar deneyin.</p>
                <div data-live-search-results></div>
            </section>
            <section class="ara-history" data-search-history aria-labelledby="r6-search-history-title">
                <div class="ara-history-head">
                    <h2 id="r6-search-history-title">Son sorgular</h2>
                    <button type="button" data-search-history-clear hidden>Temizle</button>
                </div>
                <div class="ara-history-list" data-search-history-list></div>
                <p class="ara-history-empty" data-search-history-empty>Henüz arama geçmişi yok.</p>
                <template data-search-history-row>
                    <button class="ara-history-row" type="button">
                        <x-redesign.icon name="search" />
                        <span></span>
                    </button>
                </template>
            </section>
        </div>
    </div>

    <script>window.r6SkeletonReveal?.();</script>
    <script id="r6-tepki-gruplari" type="application/json">{!! json_encode(\App\Support\CustomReactions::groups(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
    <script id="r6-custom-reactions" type="application/json">{!! json_encode(['items'=>\App\Support\CustomReactions::catalog(),'pro'=>(bool) auth()->user()?->isPro(),'upgrade'=>url('/pro')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
    <script>
        window.ografiFancyAssets = {
            fancybox: @json(asset('assets/libs/fancyapp/fancybox.umd.js')),
            carousel: @json(asset('assets/libs/fancyapp/carousel.umd.js'))
        };
    </script>
    <script src="{{ asset('assets/libs/sharer/sharer.min.js') }}"></script>
    <script src="{{ \App\Support\MinifiedAsset::url('assets/js/app.js') }}"></script>
    <script src="{{ \App\Support\MinifiedAsset::url('assets/js/init.js') }}"></script>
    <script src="{{ \App\Support\MinifiedAsset::url('assets/redesign/redesign.js') }}"></script>
    <script src="{{ asset('assets/redesign/sansur.js') }}?v={{ @filemtime(public_path('assets/redesign/sansur.js')) }}"></script>
    @auth
        {{-- Bildirim akışı ve çevrimiçi sinyali 'verified' grubunda: e-postasını doğrulamamış kullanıcıda istenmez (403 olurdu). --}}
        @if (auth()->user()->hasVerifiedEmail())
        <script>
            (() => {
                const ping = () => fetch(@json(route('presence.ping')), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' },
                }).catch(() => {});
                window.setInterval(ping, 60000);
                document.addEventListener('visibilitychange', () => { if (! document.hidden) ping(); });
            })();
        </script>
        @endif
        @include('layouts._post-composer')
    @endauth
    @include('layouts._cookie-consent')
    @if ($sidebarAdvertisement && ! auth()->user()?->isPro())
        <script>
            (() => {
                document.querySelectorAll('[data-ad-impression]').forEach(ad => {
                    fetch(ad.dataset.adImpression, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' },
                    }).catch(() => {});
                });
            })();
        </script>
    @endif
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js', { scope: '/', updateViaCache: 'none' }).catch(() => {});
        }
    </script>
    <link rel="stylesheet" href="{{ asset('assets/css/coauthor-suggestions.css') }}?v={{ @filemtime(public_path('assets/css/coauthor-suggestions.css')) }}">
    <script src="{{ asset('assets/js/coauthor-suggestions.js') }}?v={{ @filemtime(public_path('assets/js/coauthor-suggestions.js')) }}" defer></script>
    {{-- Ortak yazarlar: yazı başlığındaki yüzler ve ad satırı, "Yazarlar" listesi, düzenleme penceresindeki yönetim. --}}
    <link rel="stylesheet" href="{{ asset('assets/redesign/ortak-yazar.css') }}?v={{ @filemtime(public_path('assets/redesign/ortak-yazar.css')) }}">
    <script src="{{ asset('assets/redesign/ortak-yazar.js') }}?v={{ @filemtime(public_path('assets/redesign/ortak-yazar.js')) }}" defer></script>
    {{-- Okuma süresi/çubuğu, anket, seri, taslak, etiket takibi, kaydedilen klasörleri, yazar istatistikleri. --}}
    <link rel="stylesheet" href="{{ asset('assets/redesign/ozellikler.css') }}?v={{ @filemtime(public_path('assets/redesign/ozellikler.css')) }}">
    <script src="{{ asset('assets/redesign/ozellikler.js') }}?v={{ @filemtime(public_path('assets/redesign/ozellikler.js')) }}" defer></script>
    <link rel="stylesheet" href="{{ asset('assets/redesign/topluluk.css') }}?v={{ @filemtime(public_path('assets/redesign/topluluk.css')) }}">
    <script src="{{ asset('assets/redesign/topluluk.js') }}?v={{ @filemtime(public_path('assets/redesign/topluluk.js')) }}" defer></script>
    <script src="{{ asset('assets/js/post-edit-history.js') }}?v={{ @filemtime(public_path('assets/js/post-edit-history.js')) }}" defer></script>
    <script src="{{ asset('assets/js/post-panorama.js') }}?v=10" defer></script>
    @guest
        @if (request()->routeIs('posts.index', 'legacy.home') && ! request()->filled('q') && ($oneTapSettings = \App\Models\SiteSetting::current())?->isGoogleLoginEnabled())
            <script>
                (() => {
                    const start = async () => {
                        try {
                            const response = await fetch(@json(route('oauth.google.one-tap.challenge')), {credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'}});
                            if (!response.ok) return;
                            const {nonce} = await response.json();
                            if (!nonce || !window.google?.accounts?.id) return;
                            google.accounts.id.initialize({
                                client_id: @json($oneTapSettings->google_client_id),
                                nonce,
                                auto_select: false,
                                use_fedcm_for_prompt: true,
                                callback: ({credential}) => {
                                    if (!credential) return;
                                    const form = document.createElement('form');
                                    form.method = 'POST';
                                    form.action = @json(route('oauth.google.one-tap'));
                                    for (const [name,value] of Object.entries({_token: @json(csrf_token()), credential})) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden'; input.name = name; input.value = value; form.append(input);
                                    }
                                    document.body.append(form); form.submit();
                                }
                            });
                            google.accounts.id.prompt();
                        } catch (_) { /* Normal login remains available. */ }
                    };
                    const script = document.createElement('script');
                    script.src = 'https://accounts.google.com/gsi/client';
                    script.async = true; script.onload = start;
                    // Start the optional One Tap prompt after a real visitor interaction.
                    // Normal Google sign-in remains available on the login screen.
                    let started = false;
                    const activate = (event) => {
                        if (started || !event.isTrusted) return;
                        started = true;
                        window.removeEventListener('pointerdown', activate);
                        window.removeEventListener('keydown', activate);
                        document.head.append(script);
                    };
                    window.addEventListener('pointerdown', activate, {passive:true});
                    window.addEventListener('keydown', activate);
                })();
            </script>
        @endif
    @endguest
    @stack('scripts')
    @if ($newYearActive && $newYearSettings['snow'])
        @include('layouts._new-year-kar')
    @endif
    @if (false && $newYearActive)
        @include('layouts._new-year-effects')
        @if ($newYearSettings['corner_scene'] ?? false)
            @include('layouts._new-year-corner')
        @endif
    @endif
    @include('redesign.r6._ad-pro-dialog')
<script src="{{ asset('assets/js/spam-particles.js') }}?v={{ @filemtime(public_path('assets/js/spam-particles.js')) }}" defer></script>
</body>
</html>
