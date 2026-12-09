{{-- Google Analytics 4: basic consent mode; public pages only. --}}
@if (request()->routeIs('posts.index', 'posts.latest', 'posts.show', 'comments.latest', 'channels.index', 'channels.show', 'tags.index', 'tags.show', 'pages.show', 'shop', 'shop.product', 'santral', 'stats.index')
    && ! request()->filled('q')
    && (! request()->routeIs('posts.show') || (request()->route('post') instanceof \App\Models\Post && request()->route('post')->audience === 'public' && request()->route('post')->is_published)))
<script id="ografi-google-analytics">
(() => {
    const measurementId = 'G-W4KXGJNQJ4';
    const storageKey = 'ografi_cookie_consent_v2';
    const disableKey = 'ga-disable-' + measurementId;
    if (window.__ografiAnalyticsInitialized) return;
    window.__ografiAnalyticsInitialized = true;
    window[disableKey] = true;
    let loaded = false;
    let expiryTimer;
    const denied = {
        analytics_storage: 'denied',
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied'
    };
    const approved = { ...denied, analytics_storage: 'granted' };

    function validConsent(value) {
        const updated = Date.parse(value?.updatedAt);
        const age = Date.now() - updated;
        return value?.version === 2 && value.categories?.analytics === true &&
            Number.isFinite(updated) && age >= 0 && age < 15552000000;
    }

    function readConsent() {
        try { return JSON.parse(localStorage.getItem(storageKey) || 'null'); }
        catch (_) { return null; }
    }

    function applyConsent(value) {
        clearTimeout(expiryTimer);
        if (!validConsent(value)) {
            window[disableKey] = true;
            if (loaded) window.gtag('consent', 'update', denied);
            return;
        }
        window[disableKey] = false;
        if (!loaded) {
            loaded = true;
            window.dataLayer = window.dataLayer || [];
            window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
            window.gtag('consent', 'default', denied);
            window.gtag('consent', 'update', approved);
            window.gtag('js', new Date());
            // Do not send query strings, fragments, private referrer URLs or advertising signals.
            window.gtag('set', {
                allow_google_signals: false,
                allow_ad_personalization_signals: false,
                page_location: location.origin + location.pathname,
                page_referrer: '',
                page_title: document.title
            });
            const script = document.createElement('script');
            script.async = true;
            script.src = 'https://www.googletagmanager.com/gtm.js?id=G-W4KXGJNQJ4';
            script.id = 'ografi-google-tag';
            script.referrerPolicy = 'no-referrer';
            script.addEventListener('error', () => {
                loaded = false;
                script.remove();
            }, { once: true });
            document.head.appendChild(script);
        } else {
            window.gtag('consent', 'update', approved);
        }
        const remaining = 15552000000 - (Date.now() - Date.parse(value.updatedAt));
        // Browsers clamp long timer delays; re-evaluate on each maximum-length timer.
        expiryTimer = setTimeout(() => applyConsent(readConsent()), Math.min(remaining + 10, 2147483647));
    }

    window.addEventListener('ografi:cookie-consent-updated', event => applyConsent(event.detail));
    window.addEventListener('storage', event => {
        if (event.key === storageKey || event.key === null) applyConsent(readConsent());
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) applyConsent(readConsent());
    });
    applyConsent(readConsent());
})();
</script>
@endif
