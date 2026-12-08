{{-- Site information pages: preserve the real content geometry during navigation. --}}
<style>
    :root {
        --site-page-sk-base: #e3e3e3;
        --site-page-sk-shine: rgba(255,255,255,.58);
    }
    :root[data-theme="dark"], html.dark {
        --site-page-sk-base: #37393c;
        --site-page-sk-shine: rgba(255,255,255,.075);
    }
    @keyframes site-page-sk-shimmer {
        from { background-position: 150% 0; }
        to { background-position: -150% 0; }
    }
    @keyframes site-page-sk-reveal {
        from { opacity: .8; }
        to { opacity: 1; }
    }

    .site-page-skeleton-loading [data-site-page-skeleton] > *,
    .site-page-skeleton-loading [data-site-page-tabs] :is(a,.r6-policy-search) {
        visibility: hidden;
        pointer-events: none;
    }
    .site-page-skeleton-loading [data-site-page-tabs] .r6-site-page-tabs {
        border-color: transparent;
    }
    .site-page-skeleton-loading [data-site-page-tabs] .r6-site-page-tabs-scroll::before,
    .site-page-skeleton-loading [data-site-page-tabs] .r6-site-page-tabs-scroll::after {
        opacity: 0;
    }
    .site-page-skeleton-loading [data-site-page-tabs] .r6-policy-search-panel {
        visibility: hidden;
        pointer-events: none;
    }

    .site-page-skeleton-loading [data-site-page-skeleton] > h1,
    .site-page-skeleton-loading [data-site-page-skeleton] .editor :is(p,h1,h2,h3,h4,h5,h6,li:not(:has(p,ul,ol)),pre,td,th,figcaption,figure:not(:has(figcaption)),blockquote:not(:has(p))),
    .site-page-skeleton-loading [data-site-page-skeleton] > footer > *,
    .site-page-skeleton-loading [data-site-page-tabs] :is(.r6-site-page-tabs a,.r6-policy-search) {
        position: relative;
    }

    .site-page-skeleton-loading [data-site-page-skeleton] > h1::after,
    .site-page-skeleton-loading [data-site-page-skeleton] .editor :is(p,h1,h2,h3,h4,h5,h6,li:not(:has(p,ul,ol)),pre,td,th,figcaption,figure:not(:has(figcaption)),blockquote:not(:has(p)))::after,
    .site-page-skeleton-loading [data-site-page-skeleton] > footer > *::after,
    .site-page-skeleton-loading [data-site-page-tabs] :is(.r6-site-page-tabs a,.r6-policy-search)::after {
        content: "";
        position: absolute;
        inset: 0;
        z-index: 1;
        visibility: visible;
        pointer-events: none;
        border-radius: 7px;
        background-color: var(--site-page-sk-base);
        background-image: linear-gradient(90deg,transparent 30%,var(--site-page-sk-shine) 50%,transparent 70%);
        background-size: 220% 100%;
        animation: site-page-sk-shimmer 1.7s linear infinite;
    }

    /* Text blocks retain their original wrapping and height, including on mobile. */
    .site-page-skeleton-loading [data-site-page-skeleton] .editor :is(p,li:not(:has(p,ul,ol)),pre,td,th,blockquote:not(:has(p)))::after {
        width: 96%;
        -webkit-mask-image: repeating-linear-gradient(to bottom,transparent 0 .23lh,#000 .23lh .68lh,transparent .68lh 1lh);
        mask-image: repeating-linear-gradient(to bottom,transparent 0 .23lh,#000 .23lh .68lh,transparent .68lh 1lh);
    }
    .site-page-skeleton-loading [data-site-page-skeleton] .editor p:nth-of-type(3n+2)::after { width: 88%; }
    .site-page-skeleton-loading [data-site-page-skeleton] .editor p:nth-of-type(3n)::after { width: 76%; }
    .site-page-skeleton-loading [data-site-page-skeleton] > h1::after,
    .site-page-skeleton-loading [data-site-page-skeleton] .editor :is(h1,h2,h3,h4,h5,h6,figcaption)::after {
        top: 50%; bottom: auto; transform: translateY(-50%); height: .55em;
        width: 42%; max-width: 340px; border-radius: 999px;
    }
    .site-page-skeleton-loading [data-site-page-skeleton] .editor p:empty::after { content: none; }
    .site-page-skeleton-loading [data-site-page-skeleton] .editor img { visibility: hidden; }
    .site-page-skeleton-loading [data-site-page-skeleton] > footer > *::after {
        top: 50%; bottom: auto; height: 10px; transform: translateY(-50%); border-radius: 999px;
    }
    .site-page-skeleton-loading [data-site-page-tabs] .r6-site-page-tabs a::after {
        inset: 50% 9px auto; height: 9px; transform: translateY(-50%); border-radius: 999px;
    }
    .site-page-skeleton-loading [data-site-page-tabs] .r6-policy-search::after {
        inset: 7px; border-radius: 50%;
    }
    .site-page-skeleton-ready :is([data-site-page-skeleton],[data-site-page-tabs]) {
        animation: site-page-sk-reveal .18s ease-out both;
    }
    @media (prefers-reduced-motion: reduce) {
        .site-page-skeleton-loading [data-site-page-skeleton] *::after,
        .site-page-skeleton-loading [data-site-page-tabs] *::after,
        .site-page-skeleton-ready :is([data-site-page-skeleton],[data-site-page-tabs]) {
            animation: none;
        }
    }
</style>
<script>
    (() => {
        const root = document.documentElement;
        const loading = 'site-page-skeleton-loading';
        const ready = 'site-page-skeleton-ready';
        let watchdog, revealTimer;

        function reveal() {
            clearTimeout(watchdog);
            if (!root.classList.contains(loading)) return;
            root.classList.remove(loading);
            root.classList.add(ready);
            clearTimeout(revealTimer);
            revealTimer = setTimeout(() => root.classList.remove(ready), 200);
        }
        function begin(timeout) {
            clearTimeout(watchdog);
            clearTimeout(revealTimer);
            root.classList.remove(ready);
            root.classList.add(loading);
            watchdog = setTimeout(reveal, timeout);
        }

        if (document.readyState === 'loading') {
            begin(4000);
            document.addEventListener('DOMContentLoaded', reveal, { once: true });
        }
        window.addEventListener('click', event => {
            if (event.defaultPrevented || event.button !== 0 || event.ctrlKey ||
                event.metaKey || event.shiftKey || event.altKey) return;
            const link = event.target instanceof Element
                ? event.target.closest('[data-site-page-tabs] a[href]')
                : null;
            if (!link || link.hasAttribute('download') ||
                (link.target && link.target.toLowerCase() !== '_self')) return;
            const next = new URL(link.href, location.href);
            if (next.origin !== location.origin || next.href === location.href || next.hash) return;
            begin(8000);
        });
        window.addEventListener('pageshow', reveal);
    })();
</script>
