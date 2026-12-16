{{-- Sade yeni yıl modu (Ografi kart stili): akışın üstünde tek satırlık kart, canlı geri sayım.
     Gece yarısı "Mutlu yıllar" olur ve kartın içinde bir kez hafif konfeti patlar. Hareketi azaltan okurda animasyon yok. --}}
@php($r6NyHedef = \App\Support\NewYearMode::target($newYearSettings))
<section class="kart ny-mini" aria-label="Yeni yıl geri sayımı" data-ny-mini data-hedef="{{ $r6NyHedef->getTimestamp() * 1000 }}" data-yil="{{ $r6NyHedef->year }}">
    <style>
        .ny-mini{position:relative;overflow:hidden;display:flex;align-items:center;gap:14px;padding:16px 20px}
        .ny-mini .ny-ikon{flex:none;display:grid;place-items:center;width:44px;height:44px;border-radius:14px;background:var(--unread,#e8f0fe);color:var(--accent)}
        .ny-mini .ny-ikon svg{width:22px;height:22px;animation:ny-parla 2.4s ease-in-out infinite}
        .ny-mini .ny-g{flex:1;min-width:0}
        .ny-mini .ny-g b{display:block;font:500 16px/22px var(--font);color:var(--ink)}
        .ny-mini .ny-g span{display:block;font:400 13px/18px var(--font);color:var(--muted);font-variant-numeric:tabular-nums}
        .ny-mini .ny-yil{flex:none;padding:6px 8px;margin:-6px -8px;border-radius:12px;font:700 30px/1 var(--font);letter-spacing:-.02em;color:var(--accent);opacity:.9;cursor:pointer;touch-action:manipulation;-webkit-tap-highlight-color:transparent;transition:transform .08s ease-out,background-color .08s ease-out}
        .ny-mini .ny-yil:active{transform:scale(.92);background:var(--unread,#e8f0fe)}
        .ny-patla{position:fixed;z-index:60;width:8px;height:11px;border-radius:2px;pointer-events:none}
        .ny-kizak{position:fixed;left:0;z-index:60;pointer-events:none;filter:drop-shadow(0 4px 6px rgba(0,0,0,.15))}
        .ny-kizak svg{display:block;width:300px;height:96px;overflow:visible}
        @media (max-width:700px){.ny-kizak svg{width:220px;height:70px}}
        .ny-mini .ny-k{position:absolute;top:-8px;width:6px;height:10px;border-radius:2px;pointer-events:none;animation:ny-dus 1.6s cubic-bezier(.2,.6,.4,1) forwards}
        @keyframes ny-parla{0%,100%{transform:scale(1) rotate(0)}50%{transform:scale(1.12) rotate(8deg)}}
        @keyframes ny-dus{to{transform:translate(var(--dx),120px) rotate(540deg);opacity:0}}
        @media (max-width:700px){.ny-mini{padding:14px 16px}.ny-mini .ny-yil{font-size:26px}}
        @media (prefers-reduced-motion:reduce){.ny-mini .ny-ikon svg,.ny-mini .ny-k{animation:none}.ny-mini .ny-k{display:none}}
    </style>
    <span class="ny-ikon" aria-hidden="true"><x-redesign.icon name="sparkles" /></span>
    <div class="ny-g">
        <b data-ny-baslik>Yeni yıla {{ max(0, (int) now()->diffInDays($r6NyHedef, false)) }} gün kaldı</b>
        <span data-ny-saat>&nbsp;</span>
    </div>
    <button type="button" class="ny-yil" data-ny-surpriz aria-label="{{ $r6NyHedef->year }}: yılbaşı sürprizi">{{ $r6NyHedef->year }}</button>
    <script>
    (() => {
        const kart = document.currentScript.closest('[data-ny-mini]');
        if (!kart) return;
        const hedef = Number(kart.dataset.hedef), baslik = kart.querySelector('[data-ny-baslik]'), saat = kart.querySelector('[data-ny-saat]');
        const iki = n => String(n).padStart(2, '0');
        let kutlandi = false, zaman;
        const konfeti = () => {
            if (kutlandi || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            kutlandi = true;
            const renkler = ['var(--accent)', '#f9c74f', '#f28482', '#84dcc6'];
            for (let i = 0; i < 18; i++) {
                const k = document.createElement('i');
                k.className = 'ny-k';
                k.style.cssText = `left:${5 + Math.random() * 90}%;background:${renkler[i % 4]};--dx:${Math.round(Math.random() * 60 - 30)}px;animation-delay:${(Math.random() * .4).toFixed(2)}s`;
                kart.append(k);
                setTimeout(() => k.remove(), 2200);
            }
        };
        const guncelle = () => {
            const s = Math.max(0, Math.ceil((hedef - Date.now()) / 1000));
            if (!s) {
                baslik.textContent = 'Mutlu yıllar! 🎉';
                saat.textContent = `${kart.dataset.yil}'ye hoş geldin`;
                clearInterval(zaman);
                // yalnız yeni yılın ilk gününde, oturum başına bir kez
                if (Date.now() - hedef < 86400000) {
                    try { if (sessionStorage.getItem('ografi-ny-' + hedef)) return; sessionStorage.setItem('ografi-ny-' + hedef, '1'); } catch (_) {}
                    konfeti();
                }
                return;
            }
            const gun = Math.floor(s / 86400);
            baslik.textContent = gun ? `Yeni yıla ${gun} gün kaldı` : 'Yeni yıla son saatler';
            saat.textContent = `${iki(Math.floor(s / 3600) % 24)} sa ${iki(Math.floor(s / 60) % 60)} dk ${iki(s % 60)} sn`;
        };
        guncelle();
        zaman = setInterval(guncelle, 1000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) guncelle(); });

        // ---- 2027'ye dokununca: konfeti patlar, Noel Baba kızağıyla geçer, "ho ho ho" ve kızak çanları ----
        const dugme = kart.querySelector('[data-ny-surpriz]');
        let surprizde = false;
        const patlat = (x, y) => {
            const renkler = ['#2d7ff9', '#f9c74f', '#f28482', '#84dcc6', '#b39ddb'];
            for (let i = 0; i < 46; i++) {
                const p = document.createElement('i');
                p.className = 'ny-patla';
                p.style.cssText = `left:${x}px;top:${y}px;background:${renkler[i % renkler.length]}`;
                document.body.append(p);
                const aci = Math.random() * Math.PI * 2, guc = 70 + Math.random() * 160;
                const dx = Math.cos(aci) * guc, dy = Math.sin(aci) * guc - 60;
                p.animate([
                    { transform: 'translate(-50%,-50%) rotate(0)', opacity: 1 },
                    { transform: `translate(calc(-50% + ${dx}px), calc(-50% + ${dy}px)) rotate(${Math.random() * 360}deg)`, opacity: 1, offset: .45 },
                    { transform: `translate(calc(-50% + ${dx * 1.2}px), calc(-50% + ${dy + 220}px)) rotate(${Math.random() * 720}deg)`, opacity: 0 },
                ], { duration: 1500 + Math.random() * 600, easing: 'cubic-bezier(.15,.7,.35,1)' }).finished.then(() => p.remove(), () => p.remove());
            }
        };
        const kizak = (y, sure) => {
            const k = document.createElement('div');
            k.className = 'ny-kizak';
            k.setAttribute('aria-hidden', 'true');
            // Renkli çizim: iki geyik önde, kırmızı kızakta el sallayan Noel Baba ve hediye çuvalı, arkada altın tozu
            k.innerHTML = `<svg viewBox="0 -6 300 96" aria-hidden="true">
<defs>
<g id="nyGeyik">
<path d="M30 54 L20 63 L13 61" fill="none" stroke="#8a5530" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
<path d="M56 52 L68 57 L75 55" fill="none" stroke="#8a5530" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
<ellipse cx="42" cy="46" rx="20" ry="10.5" fill="#a8693b"/>
<ellipse cx="40" cy="50" rx="13" ry="5" fill="#c58b57"/>
<path d="M33 54 L25 65 L18 66" fill="none" stroke="#a8693b" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
<path d="M54 55 L64 64 L71 64" fill="none" stroke="#a8693b" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
<g fill="#3a2416"><circle cx="13" cy="61" r="2"/><circle cx="18" cy="66" r="2.2"/><circle cx="75" cy="55" r="2"/><circle cx="71" cy="64" r="2.2"/></g>
<ellipse cx="62" cy="41" rx="4.5" ry="3" fill="#f7f1e6"/>
<path d="M28 46 Q22 34 17 25 L26 20 Q31 31 37 41 Z" fill="#a8693b"/>
<path d="M15 14 C13 8 9 4 6 1 M11 8 L4 7 M19 14 C21 7 25 4 29 1 M23 8 L30 8" fill="none" stroke="#6b4423" stroke-width="2.3" stroke-linecap="round"/>
<ellipse cx="15" cy="21" rx="10" ry="6.5" fill="#a8693b" transform="rotate(-12 15 21)"/>
<ellipse cx="6.5" cy="24.5" rx="5.5" ry="4.2" fill="#c58b57"/>
<circle cx="2.6" cy="23.6" r="2.4" fill="#2c1a10"/>
<circle cx="13" cy="18.5" r="1.5" fill="#2c1a10"/>
<path d="M21 15 L28 12 L25 18 Z" fill="#8a5530"/>
<path d="M30 37 Q35 46 31 55" fill="none" stroke="#d43a3a" stroke-width="3.2" stroke-linecap="round"/>
<circle cx="31.5" cy="53.5" r="2.8" fill="#f2b632"/>
</g>
</defs>
<path d="M33 45 Q100 48 150 52 M103 45 Q130 48 150 52" fill="none" stroke="#6b4423" stroke-width="1.4"/>
<use href="#nyGeyik" x="0" y="0"/>
<use href="#nyGeyik" x="72" y="-4"/>
<path d="M214 50 Q200 46 204 30 Q208 18 220 20 Q232 22 232 36 Q232 50 222 52 Z" fill="#8b5a2b"/>
<path d="M214 22 Q219 17 224 21" fill="none" stroke="#5e3a1a" stroke-width="2.4" stroke-linecap="round"/>
<circle cx="211" cy="20" r="4" fill="#35a35a"/><rect x="218" y="12" width="8" height="8" rx="1.5" fill="#f2b632" transform="rotate(14 222 16)"/>
<path d="M168 52 Q164 28 184 24 Q204 24 204 52 Z" fill="#d63b3b"/>
<rect x="167" y="42" width="38" height="5" fill="#2b2b2b"/><rect x="182" y="41" width="7" height="7" rx="1" fill="none" stroke="#f2b632" stroke-width="2"/>
<path d="M172 34 Q160 26 160 14" fill="none" stroke="#d63b3b" stroke-width="7" stroke-linecap="round"/>
<circle cx="160" cy="12" r="4.4" fill="#2f8f4e"/>
<circle cx="186" cy="17" r="8" fill="#f6c9a4"/>
<path d="M177 17 Q176 33 187 34 Q197 33 195 19 Q187 24 177 17 Z" fill="#fff"/>
<path d="M178 20 Q183 22 186 20 Q189 22 193 20" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
<circle cx="179.5" cy="17.5" r="2.2" fill="#ec9c7c"/>
<circle cx="182" cy="13.5" r="1.3" fill="#2b2b2b"/>
<path d="M178 10 Q182 -3 197 2 Q204 5 206 14 L199 11 Z" fill="#d63b3b"/>
<rect x="176" y="7.5" width="22" height="5" rx="2.5" fill="#fff"/>
<circle cx="207" cy="15" r="3.4" fill="#fff"/>
<path d="M150 48 H218 Q230 48 230 60 Q230 70 216 70 H162 Q150 70 148 60 Z" fill="#c62f37"/>
<path d="M150 48 Q134 46 136 33 Q138 25 147 29 Q151 31 149 36" fill="none" stroke="#c62f37" stroke-width="5" stroke-linecap="round"/>
<path d="M151 50 H218" stroke="#f2b632" stroke-width="2.4" stroke-linecap="round"/>
<path d="M136 80 H232 Q242 80 242 71" fill="none" stroke="#e5a42b" stroke-width="3.4" stroke-linecap="round"/>
<path d="M166 70 V80 M214 70 V80" stroke="#e5a42b" stroke-width="3" stroke-linecap="round"/>
<g fill="#f5b942"><circle cx="254" cy="58" r="2.4"/><circle cx="268" cy="50" r="1.8"/><circle cx="282" cy="60" r="1.5"/><circle cx="264" cy="68" r="1.3"/><circle cx="292" cy="52" r="1.1"/></g>
</svg>`;
            k.style.top = y + 'px';
            document.body.append(k);
            const g = k.offsetWidth, ekran = innerWidth;
            const kareler = [];
            for (let i = 0; i <= 10; i++) {
                const t = i / 10;
                kareler.push({ transform: `translate(${ekran + 20 - t * (ekran + g + 40)}px, ${Math.sin(t * Math.PI * 3) * 10 - t * 40}px)`, offset: t });
            }
            k.animate(kareler, { duration: sure, easing: 'linear' }).finished.then(() => k.remove(), () => k.remove());
        };
        const ses = (sure) => {
            const AC = window.AudioContext || window.webkitAudioContext;
            if (AC) {
                const ac = new AC(), bas = ac.currentTime + .05;
                const cikis = ac.createGain(); cikis.gain.value = 1; cikis.connect(ac.destination);
                const gurultu = ac.createBuffer(1, ac.sampleRate * .05, ac.sampleRate);
                const d = gurultu.getChannelData(0); for (let i = 0; i < d.length; i++) d[i] = (Math.random() * 2 - 1) * (1 - i / d.length);
                // Kızak çanları: kısa metalik çınlamalar, kızakla birlikte sağdan sola kayar
                for (let t = 0; t < sure / 1000; t += .13 + Math.random() * .06) {
                    const an = bas + t, sol = ac.createStereoPanner ? ac.createStereoPanner() : null;
                    if (sol) { sol.pan.value = 1 - 2 * (t / (sure / 1000)); sol.connect(cikis); }
                    const hedefNode = sol || cikis, siddet = .5 + .5 * Math.sin(Math.PI * t / (sure / 1000));
                    [2637, 3136, 3951, 5274].forEach(f => {
                        const o = ac.createOscillator(), g = ac.createGain();
                        o.type = 'triangle'; o.frequency.value = f * (1 + (Math.random() - .5) * .02);
                        g.gain.setValueAtTime(0, an); g.gain.linearRampToValueAtTime(.08 * siddet, an + .003); g.gain.exponentialRampToValueAtTime(.0001, an + .22);
                        o.connect(g).connect(hedefNode); o.start(an); o.stop(an + .25);
                    });
                    const n = ac.createBufferSource(), hp = ac.createBiquadFilter(), ng = ac.createGain();
                    n.buffer = gurultu; hp.type = 'highpass'; hp.frequency.value = 6000; ng.gain.value = .12 * siddet;
                    n.connect(hp).connect(ng).connect(hedefNode); n.start(an);
                }
                setTimeout(() => ac.close(), sure + 600);
            }
            if (!AC) return;
            const ac2 = new AC(), t0 = ac2.currentTime + .1;
            const ana = ac2.createGain(); ana.gain.value = .9; ana.connect(ac2.destination);
            // "Ho ho ho!": tarayıcıda üretilen kalın ses (h nefesi + "o" ünlüsünün formantları), metin okuma motoru yok
            const ho = (an, uzun) => {
                const sure2 = uzun ? .55 : .26;
                const nefes = ac2.createBufferSource(), nb = ac2.createBuffer(1, ac2.sampleRate * .09, ac2.sampleRate), nd = nb.getChannelData(0);
                for (let i = 0; i < nd.length; i++) nd[i] = Math.random() * 2 - 1;
                nefes.buffer = nb;
                const nf = ac2.createBiquadFilter(), ng = ac2.createGain();
                nf.type = 'bandpass'; nf.frequency.value = 900; nf.Q.value = 1.2;
                ng.gain.setValueAtTime(0, an); ng.gain.linearRampToValueAtTime(.25, an + .02); ng.gain.linearRampToValueAtTime(0, an + .09);
                nefes.connect(nf).connect(ng).connect(ana); nefes.start(an);
                const o = ac2.createOscillator(), og = ac2.createGain();
                o.type = 'sawtooth';
                o.frequency.setValueAtTime(150, an + .05); o.frequency.exponentialRampToValueAtTime(uzun ? 95 : 118, an + .05 + sure2);
                if (uzun) { const v = ac2.createOscillator(), vg = ac2.createGain(); v.frequency.value = 5.5; vg.gain.value = 4; v.connect(vg).connect(o.frequency); v.start(an); v.stop(an + .7); }
                og.gain.setValueAtTime(0, an + .04); og.gain.linearRampToValueAtTime(.5, an + .09); og.gain.setValueAtTime(.5, an + sure2 - .05); og.gain.exponentialRampToValueAtTime(.001, an + .05 + sure2);
                o.connect(og);
                [[480, 7, 1], [820, 9, .55], [2600, 12, .08]].forEach(([f, q, g]) => {
                    const bp = ac2.createBiquadFilter(), bg = ac2.createGain();
                    bp.type = 'bandpass'; bp.frequency.value = f; bp.Q.value = q; bg.gain.value = g * 3;
                    og.connect(bp).connect(bg).connect(ana);
                });
                o.start(an + .04); o.stop(an + .12 + sure2);
            };
            ho(t0 + .3); ho(t0 + .68); ho(t0 + 1.06, true);
            // Jingle Bells'in ilk cümlesi, çan tınısıyla (kızak çanlarının üstünde)
            const notalar = [[659,.25],[659,.25],[659,.5],[659,.25],[659,.25],[659,.5],[659,.25],[784,.25],[523,.35],[587,.15],[659,.8]];
            let z = t0 + 1.8;
            notalar.forEach(([f, d]) => {
                [1, 2.76, 5.4].forEach((k, n) => {
                    const o = ac2.createOscillator(), g = ac2.createGain();
                    o.type = 'sine'; o.frequency.value = f * k;
                    g.gain.setValueAtTime(0, z); g.gain.linearRampToValueAtTime([.16, .06, .03][n], z + .005); g.gain.exponentialRampToValueAtTime(.0001, z + d + .4);
                    o.connect(g).connect(ana); o.start(z); o.stop(z + d + .45);
                });
                z += d;
            });
            setTimeout(() => ac2.close(), (z - t0 + 1) * 1000);
        };
        dugme?.addEventListener('click', () => {
            if (surprizde) return;
            surprizde = true;
            const r = dugme.getBoundingClientRect(), sure = 3800;
            const azHareket = matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!azHareket) {
                patlat(r.left + r.width / 2, r.top + r.height / 2);
                // kızak kartın tam üstünden, kartın ortasından geçer (sayfanın en üstüne, başlığın üstüne çıkmaz)
                const kr = kart.getBoundingClientRect(), kh = matchMedia('(max-width: 700px)').matches ? 70 : 96;
                kizak(Math.max(64, kr.top + kr.height / 2 - kh / 2 - 6), sure);
            }
            ses(sure);
            setTimeout(() => { surprizde = false; }, sure);
        });
    })();
    </script>
</section>
