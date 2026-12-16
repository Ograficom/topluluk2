{{-- Sade yeni yıl modu (Ografi kart stili): akışın üstünde tek satırlık kart, canlı geri sayım.
     Gece yarısı "Mutlu yıllar" olur ve kartın içinde bir kez hafif konfeti patlar. Hareketi azaltan okurda animasyon yok. --}}
@php($r6NyHedef = \App\Support\NewYearMode::target($newYearSettings))
<section class="kart ny-mini" aria-label="Yeni yıl geri sayımı" data-ny-mini data-hedef="{{ $r6NyHedef->getTimestamp() * 1000 }}" data-yil="{{ $r6NyHedef->year }}" data-kizak="{{ asset('assets/redesign/yilbasi-kizak.webp') }}?v=1" @if (is_file(public_path('assets/redesign/hohoho.mp3'))) data-hoho="{{ asset('assets/redesign/hohoho.mp3') }}?v={{ filemtime(public_path('assets/redesign/hohoho.mp3')) }}" @endif>
    <style>
        .ny-mini{position:relative;overflow:hidden;display:flex;align-items:center;gap:14px;padding:16px 20px}
        .ny-mini .ny-ikon{flex:none;display:grid;place-items:center;width:44px;height:44px;border-radius:14px;background:var(--unread,#e8f0fe);color:var(--accent)}
        /* kutu her zaman 44x44: sitenin genel buton/görsel kuralları onu uzatamasın */
        .ny-mini .ny-noel-dugme{width:44px!important;height:44px!important;min-width:44px;min-height:0!important;max-height:44px;padding:0!important;margin:0;border:0;flex:0 0 44px!important;align-self:center!important;box-sizing:border-box;position:relative;overflow:visible;cursor:pointer;touch-action:manipulation;-webkit-tap-highlight-color:transparent;transition:transform .08s ease-out}
        .ny-mini .ny-noel-dugme img{position:absolute!important;left:50%;bottom:2px;width:40px!important;height:auto!important;max-width:none!important;margin:0!important;transform:translateX(-50%);transform-origin:50% 100%;animation:ny-el 2.6s ease-in-out infinite;filter:drop-shadow(0 2px 2px rgba(0,0,0,.15))}
        .ny-mini .ny-noel-dugme:active{transform:scale(.9)}
        .ny-mini .ny-noel-dugme.bos img{visibility:hidden}
        @keyframes ny-el{0%,70%,100%{transform:translateX(-50%) rotate(0)}78%{transform:translateX(-50%) rotate(-7deg)}86%{transform:translateX(-50%) rotate(5deg)}94%{transform:translateX(-50%) rotate(-3deg)}}
        .ny-sahne-ort{position:fixed;inset:0;z-index:70;background:rgba(10,14,22,.45);-webkit-backdrop-filter:blur(3px);backdrop-filter:blur(3px);opacity:0;transition:opacity .25s;cursor:pointer}
        .ny-sahne-ort.acik{opacity:1}
        .ny-noel-buyuk{position:fixed;z-index:72;pointer-events:none;transform-origin:50% 100%;will-change:transform}
        .ny-balon{position:fixed;z-index:73;max-width:min(300px,calc(100vw - 32px));padding:12px 16px;border-radius:18px;background:var(--card,#fff);color:var(--ink,#111);font:500 15px/21px var(--font);box-shadow:0 10px 30px rgba(0,0,0,.25);pointer-events:none;transform-origin:50% 100%}
        .ny-balon::after{content:"";position:absolute;left:50%;bottom:-7px;width:14px;height:14px;margin-left:-7px;background:inherit;transform:rotate(45deg);border-radius:3px}
        .ny-balon small{display:block;margin-top:6px;font:400 12px/16px var(--font);color:var(--muted,#777)}
        .ny-mini .ny-g{flex:1;min-width:0}
        .ny-mini .ny-g b{display:block;font:500 16px/22px var(--font);color:var(--ink)}
        .ny-mini .ny-g span{display:block;font:400 13px/18px var(--font);color:var(--muted);font-variant-numeric:tabular-nums}
        .ny-mini .ny-yil{flex:none;padding:6px 8px;margin:-6px -8px;border-radius:12px;font:700 30px/1 var(--font);letter-spacing:-.02em;color:var(--accent);opacity:.9;cursor:pointer;touch-action:manipulation;-webkit-tap-highlight-color:transparent;transition:transform .08s ease-out,background-color .08s ease-out}
        .ny-mini .ny-yil:active{transform:scale(.92);background:var(--unread,#e8f0fe)}
        .ny-patla{position:fixed;z-index:71;width:8px;height:11px;border-radius:2px;pointer-events:none}
        .ny-kizak{position:fixed;left:0;z-index:60;pointer-events:none;}
        /* Kızak parçaları aynı resmin kırpılmış kopyaları: geyikler dörtnala zıplar (birbirinden yarım adım geride), kızak hafifçe sallanır, altın toz parıldar */
        .ny-kizak .ny-sahne{position:relative;width:320px;aspect-ratio:640/156}
        .ny-kizak .ny-sahne img{position:absolute;inset:0;width:100%;height:100%;will-change:transform}
        .ny-kizak .ny-g1{clip-path:inset(0 75.5% 0 0);transform-origin:12% 60%;animation:ny-dortnala .44s ease-in-out infinite}
        .ny-kizak .ny-g2{clip-path:inset(0 52% 0 24.5%);transform-origin:36% 60%;animation:ny-dortnala .44s ease-in-out -.22s infinite}
        .ny-kizak .ny-kz{clip-path:inset(0 15% 0 48%);transform-origin:66% 80%;animation:ny-salla .88s ease-in-out infinite}
        .ny-kizak .ny-tz{clip-path:inset(0 0 0 85%);animation:ny-parilti .5s ease-in-out infinite alternate}
        .ny-kivilcim{position:fixed;z-index:59;width:5px;height:5px;border-radius:50%;background:#f5c04a;box-shadow:0 0 6px #ffd36e;pointer-events:none}
        @keyframes ny-dortnala{0%,100%{transform:translateY(0) rotate(0)}30%{transform:translateY(-5px) rotate(-4deg)}60%{transform:translateY(-1px) rotate(2deg)}}
        @keyframes ny-salla{0%,100%{transform:translateY(0) rotate(0)}50%{transform:translateY(-3px) rotate(-1.5deg)}}
        @keyframes ny-parilti{from{opacity:.35}to{opacity:1}}
        @media (max-width:700px){.ny-kizak .ny-sahne{width:240px}}
        .ny-dusen{position:fixed;top:-60px;z-index:71;pointer-events:none;will-change:transform}
        .ny-dusen svg{display:block;width:100%;height:100%;filter:drop-shadow(0 2px 3px rgba(0,0,0,.15))}
        .ny-mini .ny-k{position:absolute;top:-8px;width:6px;height:10px;border-radius:2px;pointer-events:none;animation:ny-dus 1.6s cubic-bezier(.2,.6,.4,1) forwards}
        @keyframes ny-parla{0%,100%{transform:scale(1) rotate(0)}50%{transform:scale(1.12) rotate(8deg)}}
        @keyframes ny-dus{to{transform:translate(var(--dx),120px) rotate(540deg);opacity:0}}
        @media (max-width:700px){.ny-mini{padding:14px 16px}.ny-mini .ny-yil{font-size:26px}}
        @media (prefers-reduced-motion:reduce){.ny-mini .ny-noel-dugme img,.ny-mini .ny-k{animation:none}.ny-mini .ny-k{display:none}}
    </style>
    <button type="button" class="ny-ikon ny-noel-dugme" data-ny-noel aria-label="Noel Baba: yılbaşı gösterisi"><img src="{{ asset('assets/redesign/yilbasi-noel.webp') }}?v=1" alt="" width="293" height="360" decoding="async"></button>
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

        // ---- 2027'ye dokununca: konfeti patlar, Noel Baba kızağıyla geçer, kızak çanları ve Jingle Bells ----
        const dugme = kart.querySelector('[data-ny-surpriz]');
        dugme?.addEventListener('pointerenter', () => { new Image().src = kart.dataset.kizak; }, { once: true });
        dugme?.addEventListener('touchstart', () => { new Image().src = kart.dataset.kizak; }, { once: true, passive: true });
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
            // Hamur (kil) görünümlü çizim: iki geyik, kızakta Noel Baba ve hediye çuvalı, arkada altın tozu (saydam WebP)
            const r = kart.dataset.kizak;
            k.innerHTML = `<div class="ny-sahne"><img class="ny-tz" src="${r}" alt=""><img class="ny-kz" src="${r}" alt=""><img class="ny-g2" src="${r}" alt=""><img class="ny-g1" src="${r}" alt=""></div>`;
            k.style.top = y + 'px';
            document.body.append(k);
            const g = k.offsetWidth, ekran = innerWidth;
            const kareler = [];
            for (let i = 0; i <= 10; i++) {
                const t = i / 10;
                kareler.push({ transform: `translate(${ekran + 20 - t * (ekran + g + 40)}px, ${Math.sin(t * Math.PI * 3) * 10 - t * 40}px)`, offset: t });
            }
            const ucus = k.animate(kareler, { duration: sure, easing: 'linear' });
            // kızağın arkasından altın kıvılcımlar dökülür
            const iz = setInterval(() => {
                const b = k.getBoundingClientRect();
                const n = document.createElement('i');
                n.className = 'ny-kivilcim';
                n.style.left = (b.left + b.width * (0.84 + Math.random() * 0.06)) + 'px';
                n.style.top = (b.top + b.height * (0.35 + Math.random() * 0.35)) + 'px';
                document.body.append(n);
                n.animate([{ transform: 'translate(0,0) scale(1)', opacity: 1 }, { transform: `translate(${10 + Math.random() * 30}px, ${20 + Math.random() * 30}px) scale(.2)`, opacity: 0 }],
                    { duration: 700 + Math.random() * 400, easing: 'ease-out' }).finished.then(() => n.remove(), () => n.remove());
            }, 70);
            aktifKizak = k;
            kizaktanDusur(k, innerWidth < 700 ? 12 : 18, sure * .8);   // hediyeler kızaktan düşer
            const bitti = () => { clearInterval(iz); k.remove(); if (aktifKizak === k) aktifKizak = null; };
            ucus.finished.then(bitti, bitti);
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
            // Jingle Bells'in ilk cümlesi, çan tınısıyla (kızak çanlarının üstünde)
            const notalar = [[659,.25],[659,.25],[659,.5],[659,.25],[659,.25],[659,.5],[659,.25],[784,.25],[523,.35],[587,.15],[659,.8]];
            let z = t0 + .6;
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
        // Yılbaşı süsleri (çam, çorap, şeker, kardan adam): her dokunuşta ekranın tepesinden yağar
        const SUSLER = [
            '<svg viewBox="0 0 48 48"><path d="M24 4 L36 20 H31 L40 31 H34 L42 41 H6 L14 31 H8 L17 20 H12 Z" fill="#2e9d5b"/><path d="M24 4 L36 20 H31 L40 31 H34 L42 41 H24Z" fill="#23864b"/><rect x="20.5" y="41" width="7" height="5" rx="1" fill="#8a5530"/><path d="M15 23 Q24 27 33 22 M11 34 Q24 38 37 33" fill="none" stroke="#f2b632" stroke-width="1.8" stroke-linecap="round"/><circle cx="19" cy="17" r="1.8" fill="#e5484d"/><circle cx="28" cy="27" r="1.8" fill="#4a90e2"/><circle cx="17" cy="30" r="1.8" fill="#f2b632"/><circle cx="31" cy="36" r="1.8" fill="#e5484d"/><path d="M24 .5l1.4 2.8 3 .4-2.2 2.1.5 3-2.7-1.4-2.7 1.4.5-3-2.2-2.1 3-.4Z" fill="#f7c948"/></svg>',
            '<svg viewBox="0 0 48 48"><path d="M15 4 H31 V26 L37 32 Q41 37 37 42 Q33 46 28 43 L17 34 Q15 32 15 29 Z" fill="#d63b3b"/><path d="M15 15 H31 M15 21 H31" stroke="#fff" stroke-width="2" opacity=".55"/><rect x="13" y="3" width="20" height="8" rx="3" fill="#fff"/></svg>',
            '<svg viewBox="0 0 48 48"><path d="M30 44 V16 A8 8 0 0 0 14 16 V19" fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round"/><path d="M30 44 V16 A8 8 0 0 0 14 16 V19" fill="none" stroke="#e5484d" stroke-width="7" stroke-dasharray="3.5 3.5"/></svg>',
            '<svg viewBox="0 0 48 48"><circle cx="24" cy="34" r="11" fill="#fff" stroke="#d7e3ef" stroke-width="1.5"/><circle cx="24" cy="17" r="8" fill="#fff" stroke="#d7e3ef" stroke-width="1.5"/><rect x="16" y="6" width="16" height="3" rx="1.5" fill="#2b2b2b"/><rect x="19" y=".5" width="10" height="7" rx="1.5" fill="#2b2b2b"/><circle cx="21" cy="15.5" r="1.2" fill="#2b2b2b"/><circle cx="27" cy="15.5" r="1.2" fill="#2b2b2b"/><path d="M24 18 L30 19.5 L24 20.5Z" fill="#f39c35"/><path d="M15 24 Q24 28 33 24 L33 26.5 Q24 30.5 15 26.5Z" fill="#e5484d"/><path d="M29 26 L31 32 L28 32Z" fill="#e5484d"/><circle cx="24" cy="31" r="1.2" fill="#2b2b2b"/><circle cx="24" cy="36" r="1.2" fill="#2b2b2b"/></svg>',
        ];
        let yagan = 0;
        // Kızaktan düşen hediyeler: uçuş boyunca Noel Baba'nın çuvalının olduğu yerden birer birer düşer, dönerek yere iner
        let aktifKizak = null;
        const kizaktanDusur = (k, adet, yayilim) => {
            if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            for (let i = 0; i < adet; i++) {
                setTimeout(() => {
                    if (!k.isConnected || yagan > 60) return;
                    const b = k.getBoundingClientRect(), boy = 24 + Math.random() * 18;
                    const x = b.left + b.width * (.62 + Math.random() * .14) - boy / 2, y = b.top + b.height * .45 - boy / 2;
                    const d = document.createElement('div');
                    d.className = 'ny-dusen';
                    d.innerHTML = SUSLER[Math.floor(Math.random() * SUSLER.length)];
                    d.style.cssText = `top:${y}px;left:${x}px;width:${boy}px;height:${boy}px`;
                    document.body.append(d);
                    yagan++;
                    const yol = innerHeight - y + 60, kay = -20 - Math.random() * 60, don = (Math.random() - .5) * 540;
                    d.animate([
                        { transform: 'translate(0,0) rotate(0) scale(.4)' },
                        { transform: `translate(${kay * .4}px, ${yol * .25}px) rotate(${don * .3}deg) scale(1)`, offset: .3 },
                        { transform: `translate(${kay}px, ${yol}px) rotate(${don}deg) scale(1)` },
                    ], { duration: 1600 + Math.random() * 900, easing: 'cubic-bezier(.45,0,.8,.6)' })
                        .finished.then(() => { d.remove(); yagan--; }, () => { d.remove(); yagan--; });
                }, (i / adet) * yayilim + Math.random() * 120);
            }
        };
        const susYagdir = () => {
            if (matchMedia('(prefers-reduced-motion: reduce)').matches || yagan > 60) return;
            const adet = innerWidth < 700 ? 12 : 18;
            for (let i = 0; i < adet; i++) {
                const d = document.createElement('div');
                const boy = 26 + Math.random() * 22;
                d.className = 'ny-dusen';
                d.innerHTML = SUSLER[i % SUSLER.length];
                d.style.cssText = `left:${Math.random() * (innerWidth - boy)}px;width:${boy}px;height:${boy}px`;
                document.body.append(d);
                yagan++;
                const sure = 2600 + Math.random() * 1800, salinim = (Math.random() - .5) * 120, don = (Math.random() - .5) * 540;
                d.animate([
                    { transform: 'translate(0,0) rotate(0)' },
                    { transform: `translate(${salinim * .6}px, ${(innerHeight + 120) * .5}px) rotate(${don * .5}deg)`, offset: .5 },
                    { transform: `translate(${salinim}px, ${innerHeight + 120}px) rotate(${don}deg)` },
                ], { duration: sure, delay: Math.random() * 500, easing: 'cubic-bezier(.35,.05,.6,1)', fill: 'backwards' })
                    .finished.then(() => { d.remove(); yagan--; }, () => { d.remove(); yagan--; });
            }
        };

        // ---- Noel Baba'ya dokununca gösteri: kutudan fırlar, ekranın ortasında dans eder, "ho ho ho" der,
        //      çuvalından süs ve konfeti saçar, Ografi/2027 ile ilgili komik bir söz söyler, sonra kutusuna geri zıplar.
        //      Üst üste çok dokunulursa başı döner. Ekrana dokunmak gösteriyi bitirir. ----
        const noelDugme = kart.querySelector('[data-ny-noel]');
        const SOZLER = [
            ['Ho ho ho! 2027\'nin ilk yazısını kim yazacak?', 'Listeme baktım, bence sen ✍️'],
            ['Listemi kontrol ettim…', 'Yorumlarına bakılırsa biraz yaramazsın 😄'],
            ['Hediyen hazır! 🎁', '2027 boyunca bol okunma, bol tepki.'],
            ['Ren geyiklerim de Ografi\'ye üye oldu.', 'Abone olmayı unutma 🦌'],
            ['2027 kararım: kurabiye yok.', '…Tamam, biraz kurabiye 🍪'],
            ['Bacadan giremedim,', 'sağ sütundan girdim 🙃'],
            ['2026\'yı arşivledim.', '2027 sayfası bomboş, sen doldur 📖'],
            ['Kızağa GPS taktırdım,', 'yine de Ografi\'de kayboldum. Çok güzel yazılar var 🗺️'],
        ];
        let sozSira = Math.floor(Math.random() * SOZLER.length), sonDokunuslar = [], gosteride = false, bitir = null;
        const pop = (yukari) => {
            const AC = window.AudioContext || window.webkitAudioContext; if (!AC) return;
            const ac = new AC(), t = ac.currentTime, o = ac.createOscillator(), g = ac.createGain();
            o.type = 'sine'; o.frequency.setValueAtTime(yukari ? 300 : 900, t); o.frequency.exponentialRampToValueAtTime(yukari ? 900 : 250, t + .18);
            g.gain.setValueAtTime(.0001, t); g.gain.exponentialRampToValueAtTime(.35, t + .02); g.gain.exponentialRampToValueAtTime(.0001, t + .22);
            o.connect(g).connect(ac.destination); o.start(t); o.stop(t + .25); setTimeout(() => ac.close(), 500);
        };
        noelDugme?.addEventListener('click', () => {
            const simdi = Date.now();
            sonDokunuslar = sonDokunuslar.filter(t => simdi - t < 8000); sonDokunuslar.push(simdi);
            if (gosteride) { bitir?.(); return; }
            if (matchMedia('(prefers-reduced-motion: reduce)').matches) { if (kart.dataset.hoho) new Audio(kart.dataset.hoho).play().catch(() => {}); return; }
            gosteride = true;
            const basDondu = sonDokunuslar.length >= 4;
            const kaynak = noelDugme.querySelector('img'), r0 = kaynak.getBoundingClientRect();
            const tel = innerWidth < 700, gen = tel ? 150 : 190, yuk = gen * 360 / 293;
            const hx = innerWidth / 2 - gen / 2, hy = innerHeight / 2 - yuk / 2 + (tel ? 50 : 40);
            const ort = document.createElement('div'); ort.className = 'ny-sahne-ort'; document.body.append(ort);
            requestAnimationFrame(() => ort.classList.add('acik'));
            const n = document.createElement('img'); n.className = 'ny-noel-buyuk'; n.src = kaynak.src; n.alt = '';
            n.style.cssText = `left:${hx}px;top:${hy}px;width:${gen}px`;
            document.body.append(n); noelDugme.classList.add('bos');
            const olcek = r0.width / gen, dx = r0.left - hx, dy = r0.top - hy - (yuk - r0.height / olcek * olcek) * 0;
            const zamanlar = [], animler = [];
            const sonra = (ms, f) => zamanlar.push(setTimeout(f, ms));
            pop(true);
            // 1) kutudan fırlayış: kavisli uçuş, havada takla, yere inince jöle gibi esneme
            animler.push(n.animate([
                { transform: `translate(${dx}px, ${dy}px) scale(${olcek})` },
                { transform: `translate(${dx * .5}px, ${Math.min(dy, 0) - 160}px) scale(${olcek + (1 - olcek) * .6}) rotate(${dx > 0 ? -200 : 200}deg)`, offset: .55 },
                { transform: 'translate(0,0) scale(1.08,.86) rotate(-360deg)', offset: .85 },
                { transform: 'translate(0,0) scale(.95,1.06) rotate(-360deg)', offset: .93 },
                { transform: 'translate(0,0) scale(1) rotate(-360deg)' },
            ], { duration: 750, easing: 'cubic-bezier(.3,.6,.35,1)', fill: 'forwards' }));
            let balon = null;
            sonra(760, () => {
                n.style.transform = 'none';
                animler.forEach(a => a.cancel());
                if (kart.dataset.hoho) { const h = new Audio(kart.dataset.hoho); h.volume = .95; h.play().catch(() => {}); }
                // 2) dans (ya da baş dönmesi)
                animler.push(basDondu
                    ? n.animate([{ transform: 'rotate(0)' }, { transform: 'rotate(1080deg) scale(.9)' }, { transform: 'rotate(1080deg) translateX(-8px) rotate(-12deg)', offset: .8 }, { transform: 'rotate(1080deg) translateX(8px) rotate(10deg)' }], { duration: 1600, easing: 'ease-in-out', fill: 'forwards' })
                    : n.animate([
                        { transform: 'translateY(0) rotate(0) scale(1)' },
                        { transform: 'translateY(-26px) rotate(-10deg) scale(1.02,.98)', offset: .2 },
                        { transform: 'translateY(0) rotate(0) scale(1.06,.94)', offset: .35 },
                        { transform: 'translateY(-26px) rotate(10deg) scale(1.02,.98)', offset: .55 },
                        { transform: 'translateY(0) rotate(0) scale(1.06,.94)', offset: .7 },
                        { transform: 'translateY(-8px) rotate(-4deg) scaleX(-1)', offset: .82 },
                        { transform: 'translateY(0) rotate(0) scale(1)' },
                    ], { duration: 1500, easing: 'ease-in-out', iterations: 2 }));
                // 3) konuşma balonu
                const [s1, s2] = basDondu ? ['Yeter! Başım döndü 😵‍💫', 'Bu kadar dokunmak yaramazlar listesine yazdırır.'] : SOZLER[sozSira++ % SOZLER.length];
                balon = document.createElement('div'); balon.className = 'ny-balon'; balon.setAttribute('role', 'status');
                balon.innerHTML = '<b></b><small></small>'; balon.querySelector('b').textContent = s1; balon.querySelector('small').textContent = s2;
                document.body.append(balon);
                const bg = balon.offsetWidth;
                balon.style.left = Math.max(16, Math.min(innerWidth - bg - 16, innerWidth / 2 - bg / 2)) + 'px';
                balon.style.top = (hy - balon.offsetHeight - 14) + 'px';
                balon.animate([{ transform: 'scale(.4)', opacity: 0 }, { transform: 'scale(1.08)', opacity: 1, offset: .7 }, { transform: 'scale(1)', opacity: 1 }], { duration: 320, easing: 'ease-out' });
            });
            // 4) çuvaldan saçılan süsler ve konfeti, arkada çanlar ve Jingle Bells
            sonra(1300, () => {
                const b = n.getBoundingClientRect();
                patlat(b.left + b.width * .78, b.top + b.height * .38);
                susYagdir();
                ses(3200);
            });
            const kapat = () => {
                if (!gosteride) return;
                zamanlar.forEach(clearTimeout); zamanlar.length = 0;
                animler.forEach(a => a.cancel());
                pop(false);
                ort.classList.remove('acik');
                balon?.animate([{ opacity: 1 }, { opacity: 0, transform: 'scale(.8)' }], { duration: 180, fill: 'forwards' });
                // 5) kutusuna geri zıplar
                n.animate([
                    { transform: 'translate(0,0) scale(1)' },
                    { transform: `translate(${dx * .5}px, -120px) scale(${(1 + olcek) / 2}) rotate(15deg)`, offset: .45 },
                    { transform: `translate(${dx}px, ${dy}px) scale(${olcek})` },
                ], { duration: 520, easing: 'cubic-bezier(.4,0,.5,1)', fill: 'forwards' }).finished.finally(() => {
                    n.remove(); balon?.remove(); ort.remove(); noelDugme.classList.remove('bos');
                    gosteride = false; bitir = null;
                    noelDugme.animate([{ transform: 'scale(1.2)' }, { transform: 'scale(.92)' }, { transform: 'scale(1)' }], { duration: 300 });
                });
            };
            bitir = kapat;
            ort.addEventListener('click', kapat, { once: true });
            sonra(basDondu ? 3800 : 5200, kapat);
        });
        dugme?.addEventListener('click', () => {
            if (aktifKizak) kizaktanDusur(aktifKizak, 6, 600); // kızak geçerken tekrar dokununca kızaktan birkaç hediye daha düşer
            if (surprizde) return;
            surprizde = true;
            const r = dugme.getBoundingClientRect(), sure = 3800;
            const azHareket = matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!azHareket) {
                patlat(r.left + r.width / 2, r.top + r.height / 2);
                // kızak kartın tam üstünden, kartın ortasından geçer (sayfanın en üstüne, başlığın üstüne çıkmaz)
                const kr = kart.getBoundingClientRect(), kh = matchMedia('(max-width: 700px)').matches ? 59 : 78;
                kizak(Math.max(64, kr.top + kr.height / 2 - kh / 2 - 6), sure);
            }
            ses(sure);
            // Gerçek "ho ho ho" kaydı: public/assets/redesign/hohoho.mp3 konulursa çalınır (dosya yoksa sessizce atlanır)
            if (kart.dataset.hoho) { const h = new Audio(kart.dataset.hoho); h.volume = .9; setTimeout(() => h.play().catch(() => {}), 250); }
            setTimeout(() => { surprizde = false; }, sure);
        });
    })();
    </script>
</section>
