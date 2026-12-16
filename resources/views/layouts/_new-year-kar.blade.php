{{-- Kar: @hdcodedev/snowfall (MIT) kütüphanesinin React'siz motoru SnowEngine. Tanecikler fizikle düşer,
     sayfadaki görünür header/footer/nav/article/aside öğelerinin (ör. yazı kartları) üstüne konup birikir, zamanla erir.
     "gentle" ayarı: hafif ve sakin kar. WebGL2 yoksa kütüphane kendi Canvas 2D yedeğine geçer.
     Bir öğede kar istenmezse: data-snowfall="ignore". "Hareketi azalt" açık okurda hiç çalışmaz. --}}
<script>
(() => {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    try { sessionStorage.removeItem('ografi-kar-birikinti'); } catch (_) {}
    const yukle = () => {
        const s = document.createElement('script');
        s.src = @json(asset('assets/redesign/snowfall-hd.min.js') . '?v=' . @filemtime(public_path('assets/redesign/snowfall-hd.min.js')));
        s.async = true;
        s.onload = () => {
            if (!window.OgrafiSnowEngine) return;
            const tuval = document.createElement('canvas');
            tuval.setAttribute('aria-hidden', 'true');
            tuval.style.cssText = 'position:fixed;inset:0;width:100vw;height:100vh;pointer-events:none;z-index:29';
            document.body.appendChild(tuval);
            try { window.ografiKar = new window.OgrafiSnowEngine(tuval, 'gentle'); } catch (e) { tuval.remove(); }
        };
        document.body.appendChild(s);
    };
    // sayfa yüklendikten sonra, boşta kalınca başlat (ilk açılışı yavaşlatmasın)
    const bekle = () => ('requestIdleCallback' in window ? requestIdleCallback(yukle, { timeout: 2000 }) : setTimeout(yukle, 600));
    document.readyState === 'complete' ? bekle() : addEventListener('load', bekle, { once: true });
})();
</script>
