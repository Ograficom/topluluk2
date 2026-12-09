{{-- Measure allowlisted public pages with generic titles and paths, never user names, tag names or query data. --}}
@php
    $ga4Post = request()->routeIs('posts.show') ? request()->route('post') : null;
    $ga4PostView = $ga4Post instanceof \App\Models\Post
        && app(\App\Services\GoogleAnalyticsMeasurement::class)->eligiblePost($ga4Post);
    $ga4Page = match (true) {
        $ga4PostView => ['path' => '/posts', 'title' => 'OgraFi – Gönderi', 'event' => 'post_view'],
        request()->routeIs('tags.index') => ['path' => '/tags', 'title' => 'OgraFi – Etiketler', 'event' => 'tags_view'],
        request()->routeIs('tags.show') => ['path' => '/tags/detail', 'title' => 'OgraFi – Etiket ayrıntısı', 'event' => 'tag_view'],
        request()->routeIs('members.index', 'legacy.rating-users') => ['path' => '/members', 'title' => 'OgraFi – Kullanıcılar', 'event' => 'members_view'],
        request()->routeIs('posts.index') && !request()->filled('q') => ['path' => '/', 'title' => 'OgraFi', 'event' => null],
        default => null,
    };
@endphp
@if (request()->isMethod('GET') && $ga4Page !== null
    && app(\App\Services\GoogleAnalyticsMeasurement::class)->tagConfigured())
    @once
    <script>
    (() => {
        if (window.ografiGa4Initialized) return;
        window.ografiGa4Initialized = true;
        const measurementId = @js(config('services.ga4.measurement_id'));
        const page = @js($ga4Page);
        const pageLocation = location.origin + page.path;
        const pageTitle = page.title;
        const allowed = () => {
            try {
                const raw = document.cookie.split(';').map(part => part.trim()).find(part => part.startsWith('ografi_cookie_consent='));
                const consent = raw ? JSON.parse(decodeURIComponent(raw.slice('ografi_cookie_consent='.length))) : null;
                const age = Date.now() - Date.parse(consent?.updatedAt);
                return consent?.version === 2 && consent?.categories?.analytics === true
                    && Number.isFinite(age) && age >= 0 && age < 15552000000;
            } catch (_) { return false; }
        };
        const start = () => {
            if (window.ografiGa4Started || !allowed()) return;
            window.ografiGa4Started = true;
            window['ga-disable-' + measurementId] = false;
            window.dataLayer = window.dataLayer || [];
            window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
            window.gtag('consent', 'default', {
                analytics_storage: 'denied',
                ad_storage: 'denied',
                ad_user_data: 'denied',
                ad_personalization: 'denied'
            });
            window.gtag('consent', 'update', { analytics_storage: 'granted' });
            window.gtag('js', new Date());
            window.gtag('config', measurementId, {
                send_page_view: false,
                allow_google_signals: false,
                allow_ad_personalization_signals: false,
                cookie_domain: 'none',
                cookie_flags: 'SameSite=Lax;Secure',
                page_location: pageLocation,
                page_title: pageTitle,
                page_referrer: ''
            });
            window.gtag('event', 'page_view', {
                send_to: measurementId,
                page_location: pageLocation,
                page_title: pageTitle,
                page_referrer: ''
            });
            if (page.event) window.gtag('event', page.event, {
                send_to: measurementId,
                page_location: pageLocation,
                page_title: pageTitle,
                page_referrer: ''
            });
            const tag = document.createElement('script');
            tag.async = true;
            tag.referrerPolicy = 'no-referrer';
            tag.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(measurementId);
            document.head.appendChild(tag);
        };
        const stop = () => {
            if (!window.ografiGa4Started) return;
            window['ga-disable-' + measurementId] = true;
            window.gtag('consent', 'update', {analytics_storage:'denied'});
        };
        window.addEventListener('ografi:cookie-consent-updated', event => {
            if (!allowed()) stop();
            else if (!event.detail?.willReload) start();
        });
        window.addEventListener('storage', event => {
            if (event.key === 'ografi_cookie_consent_v2' || event.key === null) {
                if (!allowed()) stop();
                else if (!window.ografiGa4Started) start();
            }
        });
        // No Google network request is made before a valid analytics opt-in.
        start();
    })();
    </script>
    @endonce
@endif
