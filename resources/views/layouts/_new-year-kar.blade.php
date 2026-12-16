{{-- Seyrek kar: tek tuval, birkaç tane yavaşça düşer ve ekranın altında birikir. Birikinti sekme açık kaldıkça
     sayfalar arasında korunur (sessionStorage) ve belli bir yükseklikte durur. Tıklamaları engellemez,
     sekme arka plandayken durur, "hareketi azalt" açık okurda hiç çalışmaz. Alt menünün (z-index 30) altında kalır. --}}
<canvas id="ografiKar" aria-hidden="true" style="position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:29"></canvas>
<script>
(() => {
    const tuval = document.getElementById('ografiKar');
    if (!tuval || matchMedia('(prefers-reduced-motion: reduce)').matches) { tuval?.remove(); return; }
    const c = tuval.getContext('2d');
    const ANAHTAR = 'ografi-kar-birikinti', SUTUN = 6;
    let G = 0, Y = 0, oran = 1, taneler = [], yigin = [], kare = 0, sonKayit = 0;
    const telefon = () => matchMedia('(max-width: 700px)').matches;
    const tavan = () => telefon() ? 16 : 22;                 // birikintinin en çok yüksekliği (px)
    const koyu = () => document.documentElement.dataset.theme === 'dark';

    const yeniTane = (ust) => ({
        x: Math.random() * G,
        y: ust ? -10 - Math.random() * Y : Math.random() * Y,
        r: 1.4 + Math.random() * 2.2,
        hiz: 0.35 + Math.random() * 0.55,
        salinim: Math.random() * Math.PI * 2,
    });
    const boyutla = () => {
        oran = Math.min(2, window.devicePixelRatio || 1);
        G = innerWidth; Y = innerHeight;
        tuval.width = Math.round(G * oran); tuval.height = Math.round(Y * oran);
        c.setTransform(oran, 0, 0, oran, 0, 0);
        const n = Math.ceil(G / SUTUN) + 1;
        let kayitli = [];
        try { kayitli = JSON.parse(sessionStorage.getItem(ANAHTAR) || '[]'); } catch (_) {}
        yigin = Array.from({ length: n }, (_, i) => Math.min(tavan(), Number(kayitli[Math.round(i * kayitli.length / n)]) || 0));
        const adet = telefon() ? 14 : 24;                    // seyrek
        while (taneler.length < adet) taneler.push(yeniTane(false));
        taneler.length = adet;
    };
    const kaydet = () => { try { sessionStorage.setItem(ANAHTAR, JSON.stringify(yigin.map(h => Math.round(h * 10) / 10))); } catch (_) {} };
    const biriktir = (x, r) => {
        const i = Math.max(0, Math.min(yigin.length - 1, Math.round(x / SUTUN)));
        const ek = r * 0.8;
        for (let d = -3; d <= 3; d++) {
            const j = i + d;
            if (j < 0 || j >= yigin.length) continue;
            yigin[j] = Math.min(tavan(), yigin[j] + ek * (1 - Math.abs(d) / 4));
        }
        // yumuşat: komşularla farkı azalt, tepecikler kayar
        for (let k = 1; k < yigin.length - 1; k++) yigin[k] = yigin[k] * 0.6 + (yigin[k - 1] + yigin[k + 1]) * 0.2;
    };
    const ciz = () => {
        kare = requestAnimationFrame(ciz);
        c.clearRect(0, 0, G, Y);
        const beyaz = koyu() ? 'rgba(235,242,250,.85)' : 'rgba(255,255,255,.95)';
        c.fillStyle = beyaz;
        c.shadowColor = koyu() ? 'rgba(0,0,0,0)' : 'rgba(90,130,180,.75)';
        c.shadowBlur = 4;
        for (const t of taneler) {
            t.salinim += 0.012;
            t.y += t.hiz;
            t.x += Math.sin(t.salinim) * 0.35;
            const i = Math.max(0, Math.min(yigin.length - 1, Math.round(t.x / SUTUN)));
            if (t.y + t.r >= Y - yigin[i]) { biriktir(t.x, t.r); Object.assign(t, yeniTane(true)); continue; }
            c.beginPath(); c.arc(t.x, t.y, t.r, 0, Math.PI * 2); c.fill();
        }
        // birikinti
        c.shadowBlur = 6;
        c.beginPath();
        c.moveTo(0, Y);
        yigin.forEach((h, i) => c.lineTo(i * SUTUN, Y - h));
        c.lineTo(G, Y);
        c.closePath();
        c.fill();
        c.shadowBlur = 0;
        const simdi = performance.now();
        if (simdi - sonKayit > 2000) { sonKayit = simdi; kaydet(); }
    };
    const baslat = () => { if (!kare && !document.hidden) kare = requestAnimationFrame(ciz); };
    const durdur = () => { cancelAnimationFrame(kare); kare = 0; kaydet(); };
    boyutla();
    baslat();
    addEventListener('resize', () => { kaydet(); boyutla(); }, { passive: true });
    document.addEventListener('visibilitychange', () => document.hidden ? durdur() : baslat());
    addEventListener('pagehide', kaydet);
})();
</script>
