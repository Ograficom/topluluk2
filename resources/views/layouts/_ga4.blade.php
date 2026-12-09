{{-- Bootstrap Google Analytics only on the clean public homepage, after analytics consent. --}}
@if (request()->isMethod('GET') && request()->routeIs('posts.index') && request()->query() === []
    && app(\App\Services\GoogleAnalyticsMeasurement::class)->tagConfigured())
    <script type="text/plain" data-consent-category="analytics">
    (() => {
        if (window.ografiGa4Started) return;
        // Require the saved cookie as well as the consent manager's local preference.
        try {
            const raw = document.cookie.split(';').map(part => part.trim()).find(part => part.startsWith('ografi_cookie_consent='));
            const consent = raw ? JSON.parse(decodeURIComponent(raw.slice('ografi_cookie_consent='.length))) : null;
            const age = Date.now() - Date.parse(consent?.updatedAt);
            if (consent?.version !== 2 || consent?.categories?.analytics !== true
                || !Number.isFinite(age) || age < 0 || age >= 15552000000) return;
        } catch (_) { return; }

        window.ografiGa4Started = true;
        const measurementId = @js(config('services.ga4.measurement_id'));
        window.dataLayer = window.dataLayer || [];
        window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
        window.gtag('consent', 'default', {
            analytics_storage: 'granted',
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied'
        });
        window.gtag('js', new Date());
        window.gtag('config', measurementId, {
            send_page_view: false,
            allow_google_signals: false,
            allow_ad_personalization_signals: false,
            cookie_domain: 'none',
            cookie_flags: 'SameSite=Lax;Secure',
            page_location: location.origin + '/',
            page_title: 'OgraFi',
            page_referrer: ''
        });
        // Count only this real homepage visit, once, with no search terms or user identifiers.
        window.gtag('event', 'page_view', {
            send_to: measurementId,
            page_location: location.origin + '/',
            page_title: 'OgraFi',
            page_referrer: ''
        });
        const tag = document.createElement('script');
        tag.async = true;
        tag.referrerPolicy = 'no-referrer';
        tag.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(measurementId);
        document.head.appendChild(tag);

        // React immediately to a withdrawn local analytics preference, before reload.
        window.addEventListener('ografi:cookie-consent-updated', event => {
            if (event.detail?.categories?.analytics !== true) {
                window.gtag('consent', 'update', {analytics_storage:'denied'});
                window['ga-disable-' + measurementId] = true;
            }
        });
    })();
    </script>
@endif
