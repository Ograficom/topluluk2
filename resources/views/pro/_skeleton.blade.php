{{-- PRO sayfası yükleme iskeleti. Ayrı bir iskelet DOM'u yoktur: gerçek kartların kendi kutuları
     (başlıklar, satırlar, simgeler, düğmeler, çipler) yükleme sırasında yer tutucuya döner; böylece
     ölçüler birebir aynı kalır, içerik gelince kayma olmaz. Yalnız CSS animasyonu; açık/koyu tema. --}}
<style>
    :root { --pro-sk-base: #eaecef; --pro-sk-shine: rgba(255, 255, 255, .62); }
    :root[data-theme="dark"] { --pro-sk-base: #2f3134; --pro-sk-shine: rgba(255, 255, 255, .06); }
    @keyframes pro-sk-shimmer { from { background-position: 150% 0; } to { background-position: -150% 0; } }
    @keyframes pro-sk-reveal { from { opacity: .75; } to { opacity: 1; } }

    /* Yazılar görünmez, etkileşim kapalı; kart yüzeyleri ve aralıklar olduğu gibi kalır. */
    .ografi-pro-loading [data-pro-sk],
    .ografi-pro-loading [data-pro-sk] * {
        color: transparent !important;
        text-shadow: none !important;
        pointer-events: none !important;
    }
    .ografi-pro-loading [data-pro-sk] img { visibility: hidden; }

    /* Düğmeler, çipler ve simgeler: kendi boyutlarında düz yer tutucu (simgeler yuvarlak). */
    .ografi-pro-loading [data-pro-sk] :is(a.mavi, a.gri, .cip-d, .cipler a, svg:not(:is(a, .cip-d) svg)) {
        background: var(--pro-sk-base) linear-gradient(90deg, transparent 30%, var(--pro-sk-shine) 50%, transparent 70%) !important;
        background-size: 220% 100% !important;
        border-color: transparent !important;
        box-shadow: none !important;
        animation: pro-sk-shimmer 1.7s linear infinite;
    }
    .ografi-pro-loading [data-pro-sk] svg:not(:is(a, .cip-d) svg) { border-radius: 50%; }
    .ografi-pro-loading [data-pro-sk] :is(a, .cip-d) svg { visibility: hidden; }

    /* Metinler: satır yüksekliğine oturan yuvarlak çizgiler (çok satırlı metinde satır başına bir çizgi). */
    .ografi-pro-loading [data-pro-sk] :is(h1, h2, h3, .acik, .bk-ic > p, .g > b, .g > span, .bilgi-s > span, .bilgi-s > b:not(:has(*))) {
        position: relative;
    }
    .ografi-pro-loading [data-pro-sk] :is(h1, h2, h3, .acik, .bk-ic > p, .g > b, .g > span, .bilgi-s > span, .bilgi-s > b:not(:has(*)))::after {
        --sk-lh: 1lh;
        --sk-bar: 10px;
        content: "";
        position: absolute;
        inset: 0 auto 0 0;
        width: var(--sk-w, 92%);
        z-index: 2;
        border-radius: 999px;
        background: var(--pro-sk-base) linear-gradient(90deg, transparent 30%, var(--pro-sk-shine) 50%, transparent 70%);
        background-size: 220% 100%;
        animation: pro-sk-shimmer 1.7s linear infinite;
        -webkit-mask-image: repeating-linear-gradient(to bottom, transparent 0 calc((var(--sk-lh) - var(--sk-bar)) / 2), #000 calc((var(--sk-lh) - var(--sk-bar)) / 2) calc((var(--sk-lh) + var(--sk-bar)) / 2), transparent calc((var(--sk-lh) + var(--sk-bar)) / 2) var(--sk-lh));
        mask-image: repeating-linear-gradient(to bottom, transparent 0 calc((var(--sk-lh) - var(--sk-bar)) / 2), #000 calc((var(--sk-lh) - var(--sk-bar)) / 2) calc((var(--sk-lh) + var(--sk-bar)) / 2), transparent calc((var(--sk-lh) + var(--sk-bar)) / 2) var(--sk-lh));
    }
    /* Farklı uzunluklar: gerçek içeriğe yakın, düzenli bir ritim. */
    .ografi-pro-loading [data-pro-sk] h1::after { --sk-bar: 16px; --sk-w: 180px; max-width: 70%; }
    .ografi-pro-loading [data-pro-sk] h2::after { --sk-bar: 14px; --sk-w: 76%; }
    .ografi-pro-loading [data-pro-sk] h3::after { --sk-bar: 12px; --sk-w: 42%; }
    .ografi-pro-loading [data-pro-sk] .g > b::after { --sk-bar: 11px; --sk-w: 58%; }
    .ografi-pro-loading [data-pro-sk] :nth-child(even) > .g > b::after { --sk-w: 46%; }
    .ografi-pro-loading [data-pro-sk] :nth-child(3n) > .g > b::after { --sk-w: 66%; }
    .ografi-pro-loading [data-pro-sk] .g > span::after { --sk-bar: 9px; --sk-w: 88%; }
    .ografi-pro-loading [data-pro-sk] .bilgi-s > span::after { --sk-w: 42%; }
    .ografi-pro-loading [data-pro-sk] .bilgi-s:nth-child(even) > span::after { --sk-w: 30%; }
    .ografi-pro-loading [data-pro-sk] .bilgi-s > b::after { --sk-w: 64px; inset: 0 0 0 auto; max-width: 100%; }

    /* İçerik hazır: yer tutucular kısa bir geçişle gerçek içeriğe bırakır. */
    .ografi-pro-ready [data-pro-sk] { animation: pro-sk-reveal .2s ease-out both; }
    @media (prefers-reduced-motion: reduce) {
        .ografi-pro-loading [data-pro-sk] *,
        .ografi-pro-loading [data-pro-sk] *::after,
        .ografi-pro-ready [data-pro-sk] { animation: none !important; }
    }
</style>
<script>
    (() => {
        const root = document.documentElement;
        // Sayfa zaten ayrıştırıldıysa (geri/ileri önbelleği vb.) iskelet gösterilmez.
        if (document.readyState !== 'loading') return;
        root.classList.add('ografi-pro-loading');
        const reveal = () => {
            if (!root.classList.contains('ografi-pro-loading')) return;
            root.classList.remove('ografi-pro-loading');
            root.classList.add('ografi-pro-ready');
            setTimeout(() => root.classList.remove('ografi-pro-ready'), 260);
        };
        document.addEventListener('DOMContentLoaded', reveal, { once: true });
        setTimeout(reveal, 4000);
        window.addEventListener('pageshow', reveal);
    })();
</script>
