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
        .ny-kizak{position:fixed;left:0;z-index:60;pointer-events:none;white-space:nowrap;font-size:34px;line-height:1;filter:drop-shadow(0 3px 4px rgba(0,0,0,.18))}
        .ny-kizak .ny-iz{display:inline-block;width:70px;height:2px;margin-left:4px;vertical-align:middle;background:linear-gradient(90deg,rgba(249,199,79,.9),transparent);border-radius:2px}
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
            // emojiler sola bakar: kızak sağdan sola geçer, geyikler önde
            k.innerHTML = '🦌🦌🛷🎅<span class="ny-iz"></span>';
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
                const cikis = ac.createGain(); cikis.gain.value = .5; cikis.connect(ac.destination);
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
                        g.gain.setValueAtTime(0, an); g.gain.linearRampToValueAtTime(.05 * siddet, an + .003); g.gain.exponentialRampToValueAtTime(.0001, an + .22);
                        o.connect(g).connect(hedefNode); o.start(an); o.stop(an + .25);
                    });
                    const n = ac.createBufferSource(), hp = ac.createBiquadFilter(), ng = ac.createGain();
                    n.buffer = gurultu; hp.type = 'highpass'; hp.frequency.value = 6000; ng.gain.value = .12 * siddet;
                    n.connect(hp).connect(ng).connect(hedefNode); n.start(an);
                }
                setTimeout(() => ac.close(), sure + 600);
            }
            // "Ho ho ho!": tarayıcının konuşma sesiyle, kalın ve yavaş
            if ('speechSynthesis' in window) {
                const s = new SpeechSynthesisUtterance('Ho ho ho!');
                s.lang = 'en-US'; s.pitch = .2; s.rate = .75; s.volume = 1;
                const ses = speechSynthesis.getVoices().find(v => /en(-|_)(US|GB)/i.test(v.lang) && /male|david|daniel|fred|george|guy/i.test(v.name));
                if (ses) s.voice = ses;
                speechSynthesis.cancel();
                setTimeout(() => speechSynthesis.speak(s), 350);
            }
        };
        dugme?.addEventListener('click', () => {
            if (surprizde) return;
            surprizde = true;
            const r = dugme.getBoundingClientRect(), sure = 3800;
            const azHareket = matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!azHareket) {
                patlat(r.left + r.width / 2, r.top + r.height / 2);
                kizak(Math.max(12, kart.getBoundingClientRect().top - 46), sure);
            }
            ses(sure);
            setTimeout(() => { surprizde = false; }, sure);
        });
    })();
    </script>
</section>
