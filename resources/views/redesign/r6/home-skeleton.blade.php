{{-- Home-only polish. Render over the real feed: no duplicate cards or fixed content heights. --}}
<style id="r6-home-skeleton">
    :root { --r6-sk-base: #e8e9eb; --r6-sk-shine: rgba(255,255,255,.72); }
    :root[data-theme="dark"] { --r6-sk-base: #38393c; --r6-sk-shine: rgba(255,255,255,.085); }

    /* The real article retains its original padding, media ratio, margins and theme surface. */
    html.r6-skeleton-loading .akis > article.kart.yazi[data-post-id]:not(.sponsor) {
        --sk-tail: 68%;
        --sk-title-tail: 78%;
        pointer-events: none;
    }
    html.r6-skeleton-loading .akis > article.kart.yazi[data-post-id]:not(.sponsor):nth-of-type(3n+2) {
        --sk-tail: 55%;
        --sk-title-tail: 64%;
    }
    html.r6-skeleton-loading .akis > article.kart.yazi[data-post-id]:not(.sponsor):nth-of-type(3n) {
        --sk-tail: 81%;
        --sk-title-tail: 91%;
    }

    /* Repeat the actual 26px text line-height. Only the final bar is shortened. */
    html.r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) > h2::after,
    html.r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) > .ozet::after {
        inset: 6px 0;
        width: 100%;
        border-radius: 7px;
        mask: repeating-linear-gradient(to bottom,#000 0 14px,transparent 14px 26px)
                center top / calc(100% - 14px) 100% no-repeat,
              radial-gradient(circle at 7px 7px,#000 6.6px,transparent 7px)
                left top / 14px 26px repeat-y,
              radial-gradient(circle at 7px 7px,#000 6.6px,transparent 7px)
                right top / 14px 26px repeat-y;
        clip-path: polygon(0 0,100% 0,100% max(0px,calc(100% - 14px)),
            var(--sk-title-tail) max(0px,calc(100% - 14px)),var(--sk-title-tail) 100%,0 100%);
    }
    html.r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) > .ozet::after {
        inset: 7px 0;
        border-radius: 6px;
        mask: repeating-linear-gradient(to bottom,#000 0 12px,transparent 12px 26px)
                center top / calc(100% - 12px) 100% no-repeat,
              radial-gradient(circle at 6px 6px,#000 5.6px,transparent 6px)
                left top / 12px 26px repeat-y,
              radial-gradient(circle at 6px 6px,#000 5.6px,transparent 6px)
                right top / 12px 26px repeat-y;
        clip-path: polygon(0 0,100% 0,100% max(0px,calc(100% - 12px)),
            var(--sk-tail) max(0px,calc(100% - 12px)),var(--sk-tail) 100%,0 100%);
    }

    /* Cover actual coauthor, overflow menu, quoted-post and comment-avatar boxes. */
    html.r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) :is(
        .r6-ortak-yigin, .r6-post-header-actions .idug, .yorum-on, .alinti-k
    ) { position: relative; }
    html.r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) :is(
        .r6-ortak-yigin, .r6-post-header-actions .idug, .alinti-k
    )::after,
    html.r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .yorum-on::before,
    .akis article.kart.yazi[data-post-id]:not(.sponsor) .medya:not([data-sansur-gizli]):has(> img[data-r6-skeleton-image])::after {
        content: "";
        position: absolute;
        inset: 0;
        z-index: 2;
        visibility: visible !important;
        pointer-events: none;
        background-color: var(--r6-sk-base);
        background-image: linear-gradient(90deg,transparent 28%,var(--r6-sk-shine) 50%,transparent 72%);
        background-size: 220% 100%;
        animation: r6-skeleton-shimmer 1.7s linear infinite;
        border-radius: 999px;
    }
    html.r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .r6-ortak-yigin::after {
        top: 50%; bottom: auto; height: 40px; transform: translateY(-50%);
    }
    html.r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .yorum-on::before {
        width: 28px; height: 28px; right: auto; bottom: auto; border-radius: 50%;
    }
    html.r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .alinti-k::after {
        border-radius: 16px;
    }

    /* Keep circle placeholders centered inside the original reaction/action hit areas. */
    html.r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .tepki :is(a,button)::after {
        top: 50%; left: 50%; right: auto; bottom: auto;
        width: 30px; height: 30px; transform: translate(-50%,-50%);
    }
    html.r6-skeleton-loading .akis article.kart.yazi[data-post-id]:not(.sponsor) .alt .adug::after {
        top: 50%; left: 2px; right: auto; bottom: auto;
        width: 24px; height: 24px; transform: translateY(-50%);
    }
    .akis article.kart.yazi[data-post-id]:not(.sponsor) .medya:not([data-sansur-gizli]):has(> img[data-r6-skeleton-image]) {
        position: relative;
    }
    .akis article.kart.yazi[data-post-id]:not(.sponsor) .medya:not([data-sansur-gizli]):has(> img[data-r6-skeleton-image])::after {
        border-radius: inherit;
    }
    @media (prefers-reduced-motion: reduce) {
        .akis article.kart.yazi[data-post-id] .medya::after { animation: none !important; }
    }
</style>
