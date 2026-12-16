{{-- Seyrek kar: tek tuval, birkaç tane yavaşça düşer ve ekranın altında birikir. Birikinti dolmaya yakınken
     turuncu bir kar küreme aracı geçer: önündeki küreğe karı toplar, arkasında ince bir tabaka bırakır, ekrandan çıkar.
     Telefonda alt menünün (yüzen sekme çubuğu) sağı, solu ve altı karla dolu durur; kar menünün üstünde birikir, araç da onun üstünden geçer.
     Birikinti sekme açık kaldıkça sayfalar arasında korunur (sessionStorage). Tıklamaları engellemez,
     sekme arka plandayken durur, "hareketi azalt" açık okurda hiç çalışmaz. --}}
<canvas id="ografiKar" aria-hidden="true" style="position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:29"></canvas>
<script>
(() => {
    const tuval = document.getElementById('ografiKar');
    if (!tuval || matchMedia('(prefers-reduced-motion: reduce)').matches) { tuval?.remove(); return; }
    const c = tuval.getContext('2d');
    const ANAHTAR = 'ografi-kar-birikinti', SUTUN = 6;
    let G = 0, Y = 0, oran = 1, taneler = [], yigin = [], zemin = [], kare = 0, sonKayit = 0, sayac = 0, sonZaman = 0;
    let arac = null; // kar küreme aracı: { x, yon, yuk, hiz }
    let sonrakiArac = performance.now() + 8000;
    let dolguUst = null;
    const telefon = () => matchMedia('(max-width: 700px)').matches;
    const tavan = () => telefon() ? 26 : 40;                 // birikintinin en çok yüksekliği (px)
    const KENAR = 9;                                         // ekranın iki ucundaki sütunlar (köşe yığınları)
    const kenarTavan = () => telefon() ? 40 : 80;            // köşelerde kar daha yükseğe yığılır
    const tavanAt = i => (i < KENAR || i >= yigin.length - KENAR) ? kenarTavan() : tavan();
    const koyu = () => document.documentElement.dataset.theme === 'dark';

    // Zemin: normalde ekranın altı; telefonda yüzen alt menünün üst kenarı (menü görünürken)
    const zeminOlc = () => {
        const menu = document.querySelector('.alt-menu');
        const r = menu && getComputedStyle(menu).display !== 'none' ? menu.getBoundingClientRect() : null;
        const ust = r && r.height > 0 && r.top < Y ? r.top : null;
        // Menü görünürken zemin her yerde menünün üst kenarıdır; menünün sağı, solu ve altı karla doludur
        // (tuval menünün altında kaldığı için menünün kendisi görünür, çevresi karla sarılı durur)
        dolguUst = ust;
        zemin = yigin.map(() => ust !== null ? ust : Y);
    };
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
        yigin = Array.from({ length: n }, (_, i) => Number(kayitli[Math.round(i * kayitli.length / n)]) || 0);
        yigin = yigin.map((h, i) => Math.min(tavanAt(i), h));
        zeminOlc();
        const adet = telefon() ? 14 : 24;                    // seyrek
        while (taneler.length < adet) taneler.push(yeniTane(false));
        taneler.length = adet;
    };
    const kaydet = () => { try { sessionStorage.setItem(ANAHTAR, JSON.stringify(yigin.map(h => Math.round(h * 10) / 10))); } catch (_) {} };
    const sutun = x => Math.max(0, Math.min(yigin.length - 1, Math.round(x / SUTUN)));
    const biriktir = (x, r) => {
        // her tane birikintiyi belirgin büyütür: küreme sonrası kar yaklaşık yarım dakikada yeniden dolar
        const i = sutun(x), ek = r * 5.5 * Math.sqrt(Math.max(1, G / 390));
        for (let d = -3; d <= 3; d++) {
            const j = i + d;
            if (j < 0 || j >= yigin.length) continue;
            yigin[j] = Math.min(tavanAt(j), yigin[j] + ek * (1 - Math.abs(d) / 4) * (j >= yigin.length - KENAR ? 1.6 : 1));
        }
        for (let k = 1; k < yigin.length - 1; k++) yigin[k] = yigin[k] * 0.6 + (yigin[k - 1] + yigin[k + 1]) * 0.2;
    };

    // ---- kar küreme aracı ----
    const aracBaslat = () => {
        const yon = 1;                                       // hep soldan sağa küreler
        arac = { yon, x: yon > 0 ? -90 : G + 90, yuk: 0, hiz: telefon() ? 55 : 75 };
    };
    const aracIlerle = (dt) => {
        const onceki = arac.x;
        arac.x += arac.yon * arac.hiz * dt;
        const bicak = x => x + arac.yon * 34 * olcek();      // küreğin ön kenarı
        const a = Math.min(bicak(onceki), bicak(arac.x)), b = Math.max(bicak(onceki), bicak(arac.x));
        for (let i = sutun(a); i <= sutun(b); i++) {
            if (i * SUTUN < a - SUTUN || i * SUTUN > b + SUTUN) continue;
            if (i >= yigin.length - KENAR) continue;         // sağ köşedeki yığına dokunmaz, karı oraya iter
            const kalan = Math.min(yigin[i], 1.5);
            const alinan = yigin[i] - kalan;
            arac.yuk += alinan;
            if (alinan > .4) savur(alinan);                   // karı küreğin önünden havaya savurur
            yigin[i] = kalan;
        }
        if ((arac.yon > 0 && arac.x > G + 140) || (arac.yon < 0 && arac.x < -140)) {
            // küreyip getirdiği karı sağ köşeye boşaltır: köşede yamaca benzer bir yığın
            let yuk = arac.yuk;
            for (let tur = 0; tur < 40 && yuk > 1; tur++) {
                for (let k = 0; k < KENAR + 6 && yuk > 0; k++) {
                    const i = yigin.length - 1 - k;            // sağ köşeden içeri doğru
                    const hedef = kenarTavan() * Math.max(.15, 1 - k / (KENAR + 6));
                    const ek = Math.min(yuk, Math.max(0, hedef - yigin[i]) * .25);
                    yigin[i] += ek; yuk -= ek;
                }
            }
            arac = null; kaydet();
        }
    };
    const olcek = () => telefon() ? .72 : 1;
    // Savrulan kar: küreğin önünden ileri ve yukarı fışkıran taneler, yerçekimiyle düşüp söner
    let savrulan = [];
    const savur = (miktar) => {
        if (!arac || savrulan.length > 260) return;
        const s = olcek(), i = sutun(arac.x), taban = zemin[i] ?? Y;
        const bx = arac.x + arac.yon * 40 * s, bi = sutun(bx);
        const by = Math.min(taban - 22 * s, (zemin[bi] ?? Y) - (yigin[bi] || 0)) - 2;   // karın yüzeyinden fışkırır
        const adet = Math.min(8, 2 + Math.round(miktar * 1.5));
        for (let k = 0; k < adet; k++) {
            savrulan.push({
                x: bx + (Math.random() - .5) * 8, y: by - Math.random() * 6 * s,
                vx: arac.yon * (150 + Math.random() * 190) * s, vy: -(110 + Math.random() * 180) * s,
                r: (1.2 + Math.random() * 2.6) * s, omur: 0, sure: .7 + Math.random() * .6,
            });
        }
    };
    const savrulanCiz = (dt) => {
        if (!savrulan.length) return;
        c.fillStyle = koyu() ? 'rgba(235,242,250,.95)' : '#fff';
        c.shadowColor = koyu() ? 'transparent' : 'rgba(90,130,180,.7)'; c.shadowBlur = 3;
        savrulan = savrulan.filter(p => {
            p.omur += dt; p.vy += 520 * dt; p.vx *= (1 - .5 * dt);
            p.x += p.vx * dt; p.y += p.vy * dt;
            const zz = (zemin[sutun(p.x)] ?? Y) - (yigin[sutun(p.x)] || 0);
            if (p.omur > p.sure || (p.vy > 0 && p.y > zz)) return false;
            c.globalAlpha = 1 - p.omur / p.sure;
            c.beginPath(); c.arc(p.x, p.y, p.r, 0, Math.PI * 2); c.fill();
            return true;
        });
        c.globalAlpha = 1; c.shadowBlur = 0;
    };
    const yuvarlak = (x, y, w, h, r) => { c.beginPath(); c.roundRect ? c.roundRect(x, y, w, h, r) : c.rect(x, y, w, h); };
    const aracCiz = (zaman) => {
        const s = olcek(), i = sutun(arac.x), taban = zemin[i] ?? Y;
        c.save();
        c.translate(arac.x, taban - 1.5);
        c.scale(arac.yon * s, s);                           // araç yönüne bakar (+x = ön)
        // önde biriken kar yığını (küreğin önünde, taşıdıkça büyür)
        const yk = Math.min(30, 6 + Math.sqrt(arac.yuk) * 1.2), yg = Math.min(46, 14 + Math.sqrt(arac.yuk) * 1.8);
        c.fillStyle = koyu() ? 'rgba(235,242,250,.92)' : '#fff';
        c.shadowColor = koyu() ? 'transparent' : 'rgba(90,130,180,.6)'; c.shadowBlur = 5;
        c.beginPath(); c.moveTo(36, 0); c.quadraticCurveTo(38 + yg * .2, -yk * 1.1, 38 + yg * .55, -yk * .6); c.quadraticCurveTo(38 + yg, -yk * .2, 38 + yg, 0); c.closePath(); c.fill();
        c.shadowBlur = 0;
        // kürek
        c.fillStyle = '#5b6573';
        c.beginPath(); c.moveTo(30, -2); c.lineTo(38, -1); c.lineTo(36, -24); c.lineTo(28, -22); c.closePath(); c.fill();
        c.fillStyle = '#7d8896'; c.fillRect(22, -14, 8, 4);
        // gövde ve kabin
        c.fillStyle = '#f39a1d'; yuvarlak(-32, -24, 56, 16, 4); c.fill();
        c.fillStyle = '#e2861a'; c.fillRect(-32, -12, 56, 4);
        c.fillStyle = '#f39a1d'; yuvarlak(-24, -40, 24, 18, 4); c.fill();
        c.fillStyle = '#bfe3ff'; yuvarlak(-19, -36, 15, 10, 2); c.fill();
        c.fillStyle = '#2b2f36'; c.fillRect(-34, -22, 3, 12);     // arka tampon
        // egzoz ve duman
        c.fillStyle = '#4a4f57'; c.fillRect(6, -34, 3, 10);
        c.fillStyle = 'rgba(160,170,180,.45)';
        const d = (zaman / 300) % 1;
        c.beginPath(); c.arc(8 - d * 10, -38 - d * 14, 3 + d * 4, 0, Math.PI * 2); c.fill();
        // tepe lambası (yanıp söner)
        const yan = Math.floor(zaman / 220) % 2 === 0;
        c.fillStyle = '#2b2f36'; c.fillRect(-16, -43, 8, 3);
        c.fillStyle = yan ? '#ffcc33' : '#ff8a00';
        c.shadowColor = '#ffcc33'; c.shadowBlur = yan ? 10 : 2;
        yuvarlak(-15, -48, 6, 5, 2); c.fill(); c.shadowBlur = 0;
        // tekerlekler (dönen jant çizgisi)
        const don = (arac.x / 9) * arac.yon;
        [[-18, 0], [12, 0]].forEach(([tx]) => {
            c.fillStyle = '#23262b'; c.beginPath(); c.arc(tx, -7, 7, 0, Math.PI * 2); c.fill();
            c.fillStyle = '#9aa3ad'; c.beginPath(); c.arc(tx, -7, 2.8, 0, Math.PI * 2); c.fill();
            c.strokeStyle = '#9aa3ad'; c.lineWidth = 1.4; c.beginPath(); c.moveTo(tx, -7); c.lineTo(tx + Math.cos(don) * 5, -7 + Math.sin(don) * 5); c.stroke();
        });
        c.restore();
    };

    // Karın üstünde duran süsler: solda atkılı kardan adam, sağda yıldızlı süslü çam (karın yüksekliğiyle iner çıkar)
    const susCiz = () => {
        const s = olcek(), n = yigin.length;
        if (n < 20) return;
        const ayakta = (i) => (zemin[i] ?? Y) - Math.max(0, yigin[i] - 2);
        // kardan adam
        let i = Math.round(n * .14), x = i * SUTUN, y = ayakta(i);
        c.save(); c.translate(x, y); c.scale(s, s);
        c.shadowColor = 'rgba(90,130,180,.5)'; c.shadowBlur = 4;
        c.fillStyle = '#fff';
        c.beginPath(); c.arc(0, -12, 12, 0, Math.PI * 2); c.fill();
        c.beginPath(); c.arc(0, -31, 8.5, 0, Math.PI * 2); c.fill();
        c.shadowBlur = 0;
        c.fillStyle = '#2b2b2b'; c.fillRect(-9, -41, 18, 3); c.fillRect(-6, -50, 12, 10);
        c.fillStyle = '#e5484d'; c.fillRect(-6, -42.5, 12, 2);
        c.fillStyle = '#2b2b2b';
        [[-3, -33], [3, -33], [0, -15], [0, -9]].forEach(([a, b]) => { c.beginPath(); c.arc(a, b, 1.2, 0, Math.PI * 2); c.fill(); });
        c.fillStyle = '#f39c35'; c.beginPath(); c.moveTo(0, -30.5); c.lineTo(8, -29.5); c.lineTo(0, -28.5); c.fill();
        c.fillStyle = '#2e9d5b'; c.fillRect(-8, -24.5, 16, 3.5); c.fillRect(3, -22, 3.5, 7);
        c.strokeStyle = '#7a4a2a'; c.lineWidth = 1.6; c.lineCap = 'round';
        c.beginPath(); c.moveTo(-10, -18); c.lineTo(-20, -25); c.moveTo(10, -18); c.lineTo(19, -27); c.stroke();
        c.restore();
        // süslü çam
        i = Math.round(n * .86); x = i * SUTUN; y = ayakta(i);
        c.save(); c.translate(x, y); c.scale(s, s);
        c.fillStyle = '#7a4a2a'; c.fillRect(-3, -6, 6, 6);
        c.fillStyle = '#2e9d5b';
        [[-20, -6, 20, -6, -24], [-16, -18, 16, -18, -36], [-11, -30, 11, -30, -47]].forEach(([x1, y1, x2, y2, ty]) => { c.beginPath(); c.moveTo(x1, y1); c.lineTo(x2, y2); c.lineTo(0, ty); c.closePath(); c.fill(); });
        c.fillStyle = '#fff'; c.globalAlpha = .9;
        [[-20, -6, 20, -6], [-16, -18, 16, -18], [-11, -30, 11, -30]].forEach(([x1, y1, x2]) => { c.fillRect(x1 + 2, y1 - 2, x2 - x1 - 4, 2); });
        c.globalAlpha = 1;
        const renk = ['#e5484d', '#f2b632', '#4a90e2', '#e5484d', '#f2b632'];
        [[-9, -11], [8, -14], [-5, -24], [6, -28], [-2, -38]].forEach(([a, b], k) => { c.fillStyle = renk[k]; c.beginPath(); c.arc(a, b, 1.9, 0, Math.PI * 2); c.fill(); });
        c.fillStyle = '#f7c948';
        c.beginPath(); for (let k = 0; k < 10; k++) { const r = k % 2 ? 2.4 : 5.5, a = -Math.PI / 2 + k * Math.PI / 5; c.lineTo(Math.cos(a) * r, -50 + Math.sin(a) * r); } c.closePath(); c.fill();
        c.restore();
    };
    const ciz = (zaman) => {
        kare = requestAnimationFrame(ciz);
        const dt = Math.min(.05, sonZaman ? (zaman - sonZaman) / 1000 : 0); sonZaman = zaman;
        if (++sayac % 15 === 0) zeminOlc();
        c.clearRect(0, 0, G, Y);
        c.fillStyle = koyu() ? 'rgba(235,242,250,.85)' : 'rgba(255,255,255,.95)';
        c.shadowColor = koyu() ? 'rgba(0,0,0,0)' : 'rgba(90,130,180,.75)';
        c.shadowBlur = 4;
        for (const t of taneler) {
            t.salinim += 0.012;
            t.y += t.hiz;
            t.x += Math.sin(t.salinim) * 0.35;
            const i = sutun(t.x);
            if (t.y + t.r >= (zemin[i] ?? Y) - yigin[i]) { biriktir(t.x, t.r); Object.assign(t, yeniTane(true)); continue; }
            c.beginPath(); c.arc(t.x, t.y, t.r, 0, Math.PI * 2); c.fill();
        }
        // birikinti (zemin değişen yerlerde ayrı parçalar halinde), tam opak beyaz
        c.fillStyle = koyu() ? '#e9eff6' : '#fff';
        c.shadowBlur = 6;
        if (dolguUst !== null) { c.shadowBlur = 0; c.fillRect(0, dolguUst, G, Y - dolguUst); c.shadowBlur = 6; }
        let i = 0;
        while (i < yigin.length) {
            const z = zemin[i] ?? Y;
            let j = i;
            while (j + 1 < yigin.length && (zemin[j + 1] ?? Y) === z) j++;
            c.beginPath();
            c.moveTo(i * SUTUN, z);
            for (let k = i; k <= j; k++) c.lineTo(k * SUTUN, z - yigin[k]);
            c.lineTo(j * SUTUN, z);
            c.closePath(); c.fill();
            i = j + 1;
        }
        c.shadowBlur = 0;
        // dolmaya yakınsa küreme aracı gelir
        // Döngü: kar dolar, %60'a gelince küreme aracı gelip temizler, kar yeniden dolar, araç yine gelir.
        // İlk araç sayfa açıldıktan ~8 sn sonra; kar dolmasa da en geç dakikada bir geçer.
        const orta = yigin.slice(KENAR, -KENAR);
        const dolu = orta.length && orta.reduce((a, b) => a + b, 0) / orta.length > tavan() * .6;
        if (!arac && (zaman >= sonrakiArac || dolu)) { aracBaslat(); sonrakiArac = zaman + 60000; }
        if (arac) { aracIlerle(dt); if (arac) aracCiz(zaman); }
        savrulanCiz(dt);
        susCiz();
        if (zaman - sonKayit > 2000) { sonKayit = zaman; kaydet(); }
    };
    const baslat = () => { if (!kare && !document.hidden) { sonZaman = 0; kare = requestAnimationFrame(ciz); } };
    const durdur = () => { cancelAnimationFrame(kare); kare = 0; kaydet(); };
    boyutla();
    baslat();
    addEventListener('resize', () => { kaydet(); boyutla(); }, { passive: true });
    document.addEventListener('visibilitychange', () => document.hidden ? durdur() : baslat());
    addEventListener('pagehide', kaydet);
})();
</script>
