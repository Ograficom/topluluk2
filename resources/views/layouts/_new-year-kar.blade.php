{{-- Seyrek kar: tek tuval, birkaç tane yavaşça düşer ve ekranın altında kaybolur (birikinti, küreme aracı ve süsler kaldırıldı).
     Tıklamaları engellemez, sekme arka plandayken durur, "hareketi azalt" açık okurda hiç çalışmaz. --}}
<canvas id="ografiKar" aria-hidden="true" style="position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:29"></canvas>
<script>
(() => {
    const tuval = document.getElementById('ografiKar');
    if (!tuval || matchMedia('(prefers-reduced-motion: reduce)').matches) { tuval?.remove(); return; }
    const c = tuval.getContext('2d');
    let G = 0, Y = 0, taneler = [], kare = 0;
    const koyu = () => document.documentElement.dataset.theme === 'dark';
    const yeniTane = (ust) => ({
        x: Math.random() * G,
        y: ust ? -10 - Math.random() * 40 : Math.random() * Y,
        r: 1.4 + Math.random() * 2.2,
        hiz: 0.35 + Math.random() * 0.55,
        salinim: Math.random() * Math.PI * 2,
    });
    const boyutla = () => {
        const oran = Math.min(2, window.devicePixelRatio || 1);
        G = innerWidth; Y = innerHeight;
        tuval.width = Math.round(G * oran); tuval.height = Math.round(Y * oran);
        c.setTransform(oran, 0, 0, oran, 0, 0);
        const adet = innerWidth <= 700 ? 14 : 24;          // seyrek
        while (taneler.length < adet) taneler.push(yeniTane(false));
        taneler.length = adet;
    };
    const ciz = () => {
        kare = requestAnimationFrame(ciz);
        c.clearRect(0, 0, G, Y);
        c.fillStyle = koyu() ? 'rgba(235,242,250,.85)' : 'rgba(255,255,255,.95)';
        c.shadowColor = koyu() ? 'rgba(0,0,0,0)' : 'rgba(90,130,180,.75)';
        c.shadowBlur = 4;
        for (const t of taneler) {
            t.salinim += 0.012;
            t.y += t.hiz;
            t.x += Math.sin(t.salinim) * 0.35;
            if (t.y - t.r > Y) { Object.assign(t, yeniTane(true)); continue; }
            c.beginPath(); c.arc(t.x, t.y, t.r, 0, Math.PI * 2); c.fill();
        }
    };
    const baslat = () => { if (!kare && !document.hidden) kare = requestAnimationFrame(ciz); };
    const durdur = () => { cancelAnimationFrame(kare); kare = 0; };
    try { sessionStorage.removeItem('ografi-kar-birikinti'); } catch (_) {}
    boyutla();
    baslat();
    addEventListener('resize', boyutla, { passive: true });
    document.addEventListener('visibilitychange', () => document.hidden ? durdur() : baslat());
})();
</script>
