{{-- R6: render skeletons over the existing card layout, not a second feed. --}}
<style>
    :root {
        --r6-sk-base: #e3e3e3;
        --r6-sk-shine: rgba(255, 255, 255, .58);
    }
    :root[data-theme="dark"] {
        --r6-sk-base: #37393c;
        --r6-sk-shine: rgba(255, 255, 255, .075);
    }
    @keyframes r6-skeleton-shimmer {
        from { background-position: 150% 0; }
        to { background-position: -150% 0; }
    }
    @keyframes r6-skeleton-reveal {
        from { opacity: .8; }
        to { opacity: 1; }
    }

    /* Only organic post cards, the digest, popular posts and profile/channel headers.
       Preserve layout boxes, responsive image ratios and existing card surfaces. */
    .r6-skeleton-loading :is(
        .akis article.kart.yazi[data-post-id]:not(.sponsor),
        .akis .kart.haber.gundem,
        .sag [data-r6-popular-skeleton],
        .akis .kart.profil
    ) * {
        visibility: hidden !important;
        pointer-events: none !important;
    }

    .r6-skeleton-loading :is(
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .yavk,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .yazar .ad > b,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .yazar .ad > span,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .yazar .hap,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) > h2,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) > .ozet,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .medya,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) > .devam,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .tepki :is(a,button),
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .alt .adug,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .yorum-on .g,
        .akis .kart.haber.gundem > :is(a,button),
        .sag [data-r6-popular-skeleton] h3,
        .sag [data-r6-popular-skeleton] .pop,
        .sag [data-r6-popular-skeleton] .pop :is(b,span),
        .akis .kart.profil .kapak,
        .akis .kart.profil .ust3 > :is(h1,.tut,.bio,.sayi,.pop-yaz,.rozet)
    ) { position: relative; }

    .r6-skeleton-loading :is(
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .yavk,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .yazar .ad > b,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .yazar .ad > span,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .yazar .hap,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) > h2,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) > .ozet,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .medya,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) > .devam,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .tepki :is(a,button),
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .alt .adug,
        .akis article.kart.yazi[data-post-id]:not(.sponsor) .yorum-on .g,
        .akis .kart.haber.gundem > :is(a,button),
        .sag [data-r6-popular-skeleton] h3,
        .sag [data-r6-popular-skeleton] .pop :is(b,span),
        .akis .kart.profil .kapak,
        .akis .kart.profil .dug,
        .akis .kart.profil .ust3 > :is(h1,.tut,.bio,.sayi,.pop-yaz,.rozet)
    )::after,
    .r6-skeleton-loading .akis .kart.profil .ust3::before,
    .r6-skeleton-loading .sag [data-r6-popular-skeleton] .pop:has(> img)::after {
        content: "";
        position: absolute;
        inset: 0;
        visibility: visible !important;
        pointer-events: none;
        border-radius: 8px;
        z-index: 2;
        background-color: var(--r6-sk-base);
        background-image: linear-gradient(90deg, transparent 30%, var(--r6-sk-shine) 50%, transparent 70%);
        background-size: 220% 100%;
        animation: r6-skeleton-shimmer 1.7s linear infinite;
    }

    /* Post: avatar 40 px, name and metadata, title/excerpt, media and two action rows. */
    .r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .yavk::after {
        width: 40px; height: 40px; border-radius: 50%;
    }
    .r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .yazar .ad > b::after {
        top: 4px; height: 12px; width: 120px; max-width: 85%; border-radius: 999px;
    }
    .r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .yazar .ad > span::after {
        top: 4px; height: 9px; width: 92px; max-width: 72%; border-radius: 999px;
    }
    .r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .yazar .hap::after { border-radius: 999px; }
    .r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) > h2::after {
        top: 5px; bottom: 5px; width: 72%; border-radius: 999px;
        mask-image: repeating-linear-gradient(to bottom, #000 0 15px, transparent 15px 26px);
    }
    .r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) > .ozet::after {
        top: 5px; bottom: 5px; width: 96%; border-radius: 5px;
        mask-image: repeating-linear-gradient(to bottom, #000 0 11px, transparent 11px 26px);
    }
    .r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .medya::after {
        border-radius: inherit;
    }
    .r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) > .devam::after {
        top: 7px; height: 10px; width: 95%; border-radius: 999px;
    }
    .r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .tepki :is(a,button)::after {
        height: 30px; width: 30px; max-width: 100%; border-radius: 50%;
    }
    .r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .alt .adug::after {
        top: 50%; transform: translateY(-50%); width: 23px; height: 23px; border-radius: 50%;
    }
    .r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .yorum-on .g::after {
        top: 4px; height: 10px; width: 82%; border-radius: 999px;
    }

    /* Digest: keep the actual number of visible rows, spacing and more-button. */
    .r6-skeleton-loading .akis .kart.haber.gundem > a::after {
        top: 7px; height: 11px; width: 88%; border-radius: 999px;
    }
    .r6-skeleton-loading .akis .kart.haber.gundem > a:nth-of-type(3n+2)::after { width: 74%; }
    .r6-skeleton-loading .akis .kart.haber.gundem > a:nth-of-type(3n)::after { width: 63%; }
    .r6-skeleton-loading .akis .kart.haber.gundem > button::after {
        top: 6px; height: 11px; width: 92%; border-radius: 999px;
    }

    /* Sidebar: original text/eye rows, optional thumbnail at its existing size. */
    .r6-skeleton-loading .sag [data-r6-popular-skeleton] h3::after {
        top: 5px; height: 12px; width: 42%; border-radius: 999px;
    }
    .r6-skeleton-loading .sag [data-r6-popular-skeleton] .pop b::after {
        top: 5px; bottom: 3px; width: 91%; border-radius: 5px;
        mask-image: repeating-linear-gradient(to bottom, #000 0 11px, transparent 11px 22px);
    }
    .r6-skeleton-loading .sag [data-r6-popular-skeleton] .pop:nth-of-type(even) b::after { width: 76%; }
    .r6-skeleton-loading .sag [data-r6-popular-skeleton] .pop span::after {
        top: 5px; height: 8px; width: 42px; border-radius: 999px;
    }
    .r6-skeleton-loading .sag [data-r6-popular-skeleton] .pop:has(> img)::after {
        top: 6px; left: auto; right: 0; width: 56px; height: 56px; border-radius: 16px;
    }

    /* Same header for both profile and category: existing cover height,
       overlapping circular avatar, right-hand action pill and rounded text bars. */
    .r6-skeleton-loading .akis .kart.profil .kapak::after { border-radius: 0; }
    .r6-skeleton-loading .akis .kart.profil .ust3::before {
        top: -32px; left: 20px; width: 90px; height: 90px;
        border-radius: 50%; box-shadow: 0 0 0 4px var(--card);
    }
    .r6-skeleton-loading .akis .kart.profil .dug::after {
        inset: 0 0 auto auto; width: min(100%, 120px); height: 34px; border-radius: 999px;
    }
    .r6-skeleton-loading .akis .kart.profil h1::after {
        top: 7px; height: 11px; width: 35%; border-radius: 999px;
    }
    .r6-skeleton-loading .akis .kart.profil .tut::after {
        top: 6px; height: 9px; width: 15%; border-radius: 999px;
    }
    .r6-skeleton-loading .akis .kart.profil .bio::after {
        top: 5px; bottom: 5px; width: 96%; border-radius: 5px;
        mask-image: repeating-linear-gradient(to bottom, #000 0 10px, transparent 10px 22px);
    }
    .r6-skeleton-loading .akis .kart.profil :is(.sayi,.pop-yaz,.rozet)::after {
        top: 6px; height: 10px; width: 36%; border-radius: 999px;
    }
    .r6-skeleton-loading .akis .kart.profil .pop-yaz::after { width: 24%; }
    .r6-skeleton-loading .akis .kart.profil .rozet::after { width: 14%; }
    @media (max-width: 700px) {
        .r6-skeleton-loading .akis .kart.profil .ust3::before { left: 16px; }
    }

    /* A media request may outlive DOM readiness; use the same subtle effect. */
    .akis article.kart.yazi[data-post-id]:not(.sponsor) img[data-r6-skeleton-image],
    .akis article.kart.yazi[data-post-id]:not(.sponsor) .post__media-loader {
        background-color: var(--r6-sk-base);
        background-image: linear-gradient(90deg, transparent 30%, var(--r6-sk-shine) 50%, transparent 70%);
        background-size: 220% 100%;
        animation: r6-skeleton-shimmer 1.7s linear infinite;
    }
    .akis article.kart.yazi[data-post-id]:not(.sponsor) img[data-r6-skeleton-image] { color: transparent; }
    .akis article.kart.yazi[data-post-id]:not(.sponsor) .post__media-loader .loader { display: none; }

    .r6-skeleton-ready :is(.akis article.kart.yazi[data-post-id]:not(.sponsor), .akis .kart.haber.gundem, .sag [data-r6-popular-skeleton], .akis .kart.profil) {
        animation: r6-skeleton-reveal .18s ease-out both;
    }
    @media (prefers-reduced-motion: reduce) {
        .r6-skeleton-loading *,
        .r6-skeleton-loading *::before,
        .r6-skeleton-loading *::after,
        .r6-skeleton-ready :is(.akis article.kart.yazi[data-post-id], .akis .kart.haber.gundem, .sag [data-r6-popular-skeleton], .akis .kart.profil),
        .akis img[data-r6-skeleton-image],
        .akis .post__media-loader { animation: none !important; }
    }

    /* Discover directory: use the actual card and row dimensions, never duplicate the feed. */
    .r6-directory-avatar { display:flex; flex:none; width:40px; height:40px; }
    .r6-skeleton-loading [data-r6-directory-skeleton] * {
        visibility:hidden !important;
        pointer-events:none !important;
    }
    .r6-skeleton-loading [data-r6-directory-skeleton] :is(
        .sayfa-bas h1,.sayfa-bas a,.ara-k,.cipler a,
        .kanal-s > a:first-child:not(.hap),.r6-directory-avatar,
        .kanal-s > div > b,.kanal-s > div > span,.kanal-s .hap,.kanal-s .no,
        .liste > p
    ) { position:relative; }
    .r6-skeleton-loading [data-r6-directory-skeleton] :is(
        .sayfa-bas h1,.sayfa-bas a,.ara-k,.cipler a,
        .kanal-s > a:first-child:not(.hap),.r6-directory-avatar,
        .kanal-s > div > b,.kanal-s > div > span,.kanal-s .hap,.kanal-s .no,
        .liste > p
    )::after,
    [data-r6-directory-skeleton] :is(.kanal-s > a:first-child:not(.hap),.r6-directory-avatar):has(img[data-r6-skeleton-image])::after {
        content:""; position:absolute; inset:0; z-index:2; visibility:visible !important;
        pointer-events:none; border-radius:999px;
        background-color:var(--r6-sk-base);
        background-image:linear-gradient(90deg,transparent 30%,var(--r6-sk-shine) 50%,transparent 70%);
        background-size:220% 100%; animation:r6-skeleton-shimmer 1.7s linear infinite;
    }
    .r6-skeleton-loading [data-r6-directory-skeleton] .sayfa-bas h1::after { top:50%; bottom:auto; height:13px; width:100%; transform:translateY(-50%); }
    .r6-skeleton-loading [data-r6-directory-skeleton] .sayfa-bas a::after { top:50%; bottom:auto; height:10px; transform:translateY(-50%); }
    .r6-skeleton-loading [data-r6-directory-skeleton] .ara-k::after { border-radius:inherit; }
    .r6-skeleton-loading [data-r6-directory-skeleton] .kanal-s > div > b::after {
        top:50%; bottom:auto; height:12px; width:74%; max-width:132px; transform:translateY(-50%);
    }
    .r6-skeleton-loading [data-r6-directory-skeleton] .kanal-s:nth-child(even) > div > b::after { width:58%; max-width:108px; }
    .r6-skeleton-loading [data-r6-directory-skeleton] .kanal-s > div > span::after {
        top:50%; bottom:auto; height:9px; width:100%; max-width:116px; transform:translateY(-50%);
    }
    .r6-skeleton-loading [data-r6-directory-skeleton] .kanal-s .no::after { inset:50% 5px auto; height:10px; transform:translateY(-50%); }
    .r6-skeleton-loading [data-r6-directory-skeleton] .liste > p::after { top:50%; bottom:auto; height:10px; width:65%; transform:translateY(-50%); }
    [data-r6-directory-skeleton] :is(.kanal-s > a:first-child:not(.hap),.r6-directory-avatar):has(img[data-r6-skeleton-image]) { position:relative; }
    [data-r6-directory-skeleton] img[data-r6-skeleton-image] { visibility:hidden; }
    .r6-skeleton-ready [data-r6-directory-skeleton] { animation:r6-skeleton-reveal .18s ease-out both; }
    @media(prefers-reduced-motion:reduce) {
        [data-r6-directory-skeleton], [data-r6-directory-skeleton] *::after { animation:none !important; }
    }

    /* Klasör sayfaları: klasör çipleri (hap) ve klasör başlığı (ad, sahibi/yazı sayısı, Paylaş). */
    .r6-skeleton-loading [data-r6-folder-skeleton] :is(.r6-klasor-cip, .r6-klasor-bilgi > b, .r6-klasor-bilgi > span, .r6-klasor-dugmeler .gri, .r6-klasor-duzenle > summary, .bk-ic > h1, .bk-ic > p, .bas-k > .gri) {
        position: relative; color: transparent !important; pointer-events: none !important;
    }
    .r6-skeleton-loading [data-r6-folder-skeleton] :is(.r6-klasor-cip, .r6-klasor-dugmeler .gri, .r6-klasor-duzenle > summary, .bas-k > .gri) {
        border-color: transparent !important; box-shadow: none !important;
    }
    .r6-skeleton-loading [data-r6-folder-skeleton] :is(.r6-klasor-cip, .r6-klasor-bilgi, .r6-klasor-dugmeler, .bk-ic, .bas-k > .gri) * { visibility: hidden !important; }
    .r6-skeleton-loading [data-r6-folder-skeleton] :is(.r6-klasor-cip, .r6-klasor-bilgi > b, .r6-klasor-bilgi > span, .r6-klasor-dugmeler .gri, .r6-klasor-duzenle > summary, .bk-ic > h1, .bk-ic > p, .bas-k > .gri)::after {
        content: ""; position: absolute; inset: 0; z-index: 2; visibility: visible !important; pointer-events: none;
        border-radius: 999px;
        background-color: var(--r6-sk-base);
        background-image: linear-gradient(90deg, transparent 30%, var(--r6-sk-shine) 50%, transparent 70%);
        background-size: 220% 100%;
        animation: r6-skeleton-shimmer 1.7s linear infinite;
    }
    .r6-skeleton-loading [data-r6-folder-skeleton] .bk-ic > h1::after { top: 50%; bottom: auto; height: 16px; width: 160px; max-width: 70%; transform: translateY(-50%); }
    .r6-skeleton-loading [data-r6-folder-skeleton] :is(.bk-ic > p, .r6-klasor-bilgi > span)::after { top: 50%; bottom: auto; height: 10px; width: 210px; max-width: 85%; transform: translateY(-50%); }
    .r6-skeleton-loading [data-r6-folder-skeleton] .r6-klasor-bilgi > b::after { top: 50%; bottom: auto; height: 13px; width: 120px; max-width: 70%; transform: translateY(-50%); }
    .r6-skeleton-ready [data-r6-folder-skeleton] { animation: r6-skeleton-reveal .18s ease-out both; }
    @media (prefers-reduced-motion: reduce) {
        .r6-skeleton-loading [data-r6-folder-skeleton] *::after, .r6-skeleton-ready [data-r6-folder-skeleton] { animation: none !important; }
    }
</style>
@if (request()->routeIs('posts.index') && ! request()->filled('q'))
    @include('redesign.r6.home-skeleton')
@endif
<script>
    (() => {
        const root = document.documentElement;
        const home = document.getElementById('r6-home-skeleton') !== null;
        let watchdog, clearReady, navigationTimer;
        const loading = 'r6-skeleton-loading';
        const ready = 'r6-skeleton-ready';
        function reveal() {
            clearTimeout(navigationTimer);
            clearTimeout(watchdog);
            if (!root.classList.contains(loading)) return;
            root.classList.remove(loading);
            root.classList.add(ready);
            clearTimeout(clearReady);
            clearReady = setTimeout(() => root.classList.remove(ready), 220);
        }
        function begin(timeout) {
            clearTimeout(navigationTimer);
            clearTimeout(watchdog);
            clearTimeout(clearReady);
            root.classList.remove(ready);
            root.classList.add(loading);
            watchdog = setTimeout(reveal, timeout);
        }
        function trackMedia() {
            document.querySelectorAll('.akis article.kart.yazi[data-post-id]:not(.sponsor) img.post__media-image, [data-shop-featured-skeleton] .sf-image img, [data-r6-directory-skeleton] .kanal-s img').forEach(img => {
                if (img.complete) return;
                const finish = () => {
                    img.removeAttribute('data-r6-skeleton-image');
                    img.removeEventListener('load', finish);
                    img.removeEventListener('error', finish);
                };
                img.addEventListener('load', finish);
                img.addEventListener('error', finish);
                img.setAttribute('data-r6-skeleton-image', '');
                if (img.complete) finish();
            });
        }
        // Layout, sunucudan gelen içerik ayrıştırılır ayrıştırılmaz (sayfa sonundaki betikler
        // inmeden) bunu çağırır; böylece LCP görseli betikleri beklemeden görünür.
        window.r6SkeletonReveal = () => {
            if (!root.classList.contains(loading)) return;
            trackMedia();
            reveal();
        };
        if (document.readyState === 'loading') {
            begin(4000);
            document.addEventListener('DOMContentLoaded', () => {
                trackMedia();
                reveal();
            }, {once:true});
        } else {
            trackMedia();
        }
        // Native filter/pagination requests keep the existing feed geometry.
        window.addEventListener('click', event => {
            if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            const a = event.target instanceof Element ? event.target.closest('a[href]') : null;
            if (!a || a.hasAttribute('download') || (a.target && a.target.toLowerCase() !== '_self')) return;
            const next = new URL(a.href, location.href);
            if (next.origin !== location.origin || next.pathname !== location.pathname || next.href === location.href ||
                next.hash || next.searchParams.has('q')) return;
            // Fast homepage navigation should not flash a placeholder; slow filter/pagination
            // requests reuse the current card geometry while the next document is pending.
            if (home) {
                clearTimeout(navigationTimer);
                navigationTimer = setTimeout(() => begin(8000), 120);
            } else {
                begin(8000);
            }
        });
        window.addEventListener('pageshow', reveal);
    })();
</script>
