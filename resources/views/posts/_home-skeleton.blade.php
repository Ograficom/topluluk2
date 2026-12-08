{{-- Home feed only: keep the server-rendered cards in the layout while loading. --}}
<style>
    :root {
        --home-sk-base: #e9eaec;
        --home-sk-glint: rgba(255, 255, 255, .62);
    }
    :root[data-theme="dark"] {
        --home-sk-base: #34363a;
        --home-sk-glint: rgba(255, 255, 255, .075);
    }

    @keyframes ografi-home-shimmer {
        from { background-position: 200% 0; }
        to { background-position: -200% 0; }
    }
    @keyframes ografi-home-reveal {
        from { opacity: .76; }
        to { opacity: 1; }
    }

    /* No replacement cards or fixed outer heights: preserve the actual feed geometry. */
    .home-feed-loading [data-home-skeleton] > * {
        visibility: hidden;
        pointer-events: none;
    }

    .home-feed-loading [data-home-skeleton] :is(
        .avatar, .user-box-content > .name, .user-box-content > .meta,
        .post__short-title, .post__short > .text-clamp-3, .post__tags,
        .post__media, .post-quote-section, .post__footer-stats,
        .post__footer > a, .post__options .btn, .post__options-count,
        .post__bestcomm-text
    ) {
        position: relative;
    }

    .home-feed-loading [data-home-skeleton] :is(
        .avatar, .user-box-content > .name, .user-box-content > .meta,
        .post__short-title, .post__short > .text-clamp-3, .post__tags,
        .post__media, .post-quote-section, .post__footer-stats,
        .post__footer > a, .post__options .btn, .post__options-count,
        .post__bestcomm-text
    )::after,
    .home-feed-loading [data-home-skeleton] .post__short > .text-clamp-3::before {
        content: "";
        position: absolute;
        inset: 0;
        visibility: visible;
        pointer-events: none;
        border-radius: 8px;
        z-index: 1;
    }

    .home-feed-loading [data-home-skeleton] :is(
        .avatar, .user-box-content > .name, .user-box-content > .meta,
        .post__short-title, .post__short > .text-clamp-3, .post__tags,
        .post__media, .post-quote-section, .post__footer-stats,
        .post__footer > a, .post__options .btn, .post__options-count,
        .post__bestcomm-text
    )::after,
    .home-feed-loading [data-home-skeleton] .post__short > .text-clamp-3::before,
    [data-home-skeleton] .post__media-loader,
    [data-home-skeleton] img[data-home-image-loading] {
        background-color: var(--home-sk-base);
        background-image: linear-gradient(90deg, transparent 32%, var(--home-sk-glint) 50%, transparent 68%);
        background-size: 220% 100%;
        animation: ografi-home-shimmer 1.65s linear infinite;
    }

    .home-feed-loading [data-home-skeleton] :is(.avatar, .post__options .btn)::after {
        border-radius: 50%;
        width: min(100%, 40px);
        aspect-ratio: 1;
        height: auto;
        top: 50%;
        bottom: auto;
        left: 50%;
        right: auto;
        transform: translate(-50%, -50%);
    }
    .home-feed-loading [data-home-skeleton] .avatar::after { width: 100%; }
    .home-feed-loading [data-home-skeleton] :is(
        .user-box-content > .name, .user-box-content > .meta,
        .post__short-title, .post__tags, .post__footer-stats,
        .post__footer > a, .post__options-count, .post__bestcomm-text
    )::after {
        top: 18%;
        bottom: 18%;
        max-height: 14px;
        border-radius: 999px;
    }
    .home-feed-loading [data-home-skeleton] .user-box-content > .name::after { width: 94%; max-width: 140px; }
    .home-feed-loading [data-home-skeleton] .user-box-content > .meta::after { width: 72%; max-width: 105px; max-height: 10px; }
    .home-feed-loading [data-home-skeleton] .post__short-title::after { width: 82%; max-height: 17px; }
    .home-feed-loading [data-home-skeleton] .post__short > .text-clamp-3::before,
    .home-feed-loading [data-home-skeleton] .post__short > .text-clamp-3::after {
        height: min(12px, 65%);
        border-radius: 999px;
    }
    .home-feed-loading [data-home-skeleton] .post__short > .text-clamp-3::before { top: 10%; bottom: auto; width: 96%; }
    .home-feed-loading [data-home-skeleton] .post__short > .text-clamp-3::after { top: auto; bottom: 10%; width: 64%; }
    .home-feed-loading [data-home-skeleton] .post__tags::after { width: 42%; max-height: 11px; }
    .home-feed-loading [data-home-skeleton] .post__footer-stats::after { width: 78%; max-height: 10px; }
    .home-feed-loading [data-home-skeleton] .post__media::after { border-radius: inherit; }
    .home-feed-loading [data-home-skeleton] .post-quote-section::after { inset: 0 13px; }
    .home-feed-loading [data-home-skeleton] .post__bestcomm-text::after { width: 85%; }

    [data-home-skeleton] .post__media-loader .loader { display: none; }
    .home-feed-ready:not(.home-feed-loading) [data-home-skeleton] {
        animation: ografi-home-reveal .18s ease-out both;
    }

    @media (prefers-reduced-motion: reduce) {
        .home-feed-loading [data-home-skeleton] *::before,
        .home-feed-loading [data-home-skeleton] *::after,
        [data-home-skeleton] .post__media-loader,
        [data-home-skeleton] img[data-home-image-loading],
        .home-feed-ready [data-home-skeleton] {
            animation: none;
        }
    }
</style>
<script>
    (() => {
        const root = document.documentElement;
        const home = new URL(@json(route('posts.index')), location.href);
        let recoveryTimer;
        let revealTimer;

        function begin(timeout) {
            clearTimeout(recoveryTimer);
            clearTimeout(revealTimer);
            root.classList.remove('home-feed-ready');
            root.classList.add('home-feed-loading');
            recoveryTimer = setTimeout(reveal, timeout);
        }

        function reveal() {
            clearTimeout(recoveryTimer);
            if (!root.classList.contains('home-feed-loading')) return;
            root.classList.remove('home-feed-loading');
            root.classList.add('home-feed-ready');
            clearTimeout(revealTimer);
            revealTimer = setTimeout(() => root.classList.remove('home-feed-ready'), 200);
        }

        function trackImages() {
            document.querySelectorAll('[data-home-skeleton] img.post__media-image, [data-shop-featured-skeleton] .sf-image img').forEach(image => {
                if (image.complete) return;
                const finish = () => {
                    image.removeAttribute('data-home-image-loading');
                    image.removeEventListener('load', finish);
                    image.removeEventListener('error', finish);
                };
                image.addEventListener('load', finish);
                image.addEventListener('error', finish);
                image.setAttribute('data-home-image-loading', '');
                if (image.complete) finish();
            });
        }

        // Do not delay a ready feed or block normal navigation.
        if (document.readyState === 'loading') {
            begin(4000);
            document.addEventListener('DOMContentLoaded', () => {
                trackImages();
                reveal();
            }, { once: true });
        } else {
            trackImages();
        }

        // Native filter/pagination navigation: retain the existing card geometry
        // while the next server-rendered feed is requested.
        window.addEventListener('click', event => {
            if (event.defaultPrevented || event.button !== 0 || event.ctrlKey ||
                event.metaKey || event.shiftKey || event.altKey) return;
            const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
            if (!link || link.hasAttribute('download') ||
                (link.target && link.target.toLowerCase() !== '_self')) return;
            const url = new URL(link.href, location.href);
            if (url.origin !== home.origin || url.pathname !== home.pathname ||
                url.hash || url.searchParams.get('q')) return;
            if (!document.querySelector('[data-home-skeleton]')) return;
            begin(8000);
        });
        // Restore content on failed/abandoned navigation or a back-forward cache hit.
        window.addEventListener('pageshow', reveal);
    })();
</script>
