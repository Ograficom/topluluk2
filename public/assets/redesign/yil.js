/* 2026 yıl özeti — yılbaşı deneyimi (yil.css). Bölümler:
   ses (Web Audio ile üretilir, dosya yok; düğmeyle kapatılır), havai fişek ve dokunma patlamaları, 2027 geri sayımı,
   kaydırınca belirme ve akan sayılar, kazı-kazan unvan, çevrilen kartlar, çalınabilen aylık ritim, hediye kutusu,
   yanan yılbaşı ışıkları, dilek feneri, konfeti ve 5 gizli sürpriz. Hareket azaltma tercihinde ağır efektler kapalı. */
(() => {
  'use strict';
  const root = document.querySelector('[data-yil]');
  if (!root) return;
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fmt = new Intl.NumberFormat('tr-TR');
  const store = {
    get(key, fallback) { try { const v = localStorage.getItem(key); return v === null ? fallback : JSON.parse(v); } catch (_) { return fallback; } },
    set(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch (_) { /* kapalı */ } },
  };
  const toast = message => window.ografiToast?.success?.(message);
  const rand = (a, b) => a + Math.random() * (b - a);
  const pick = list => list[Math.floor(Math.random() * list.length)];

  /* ================= Ses ================= */
  let audio = null;
  let soundOn = store.get('yil2-ses', true);
  let interacted = false;
  const ctx = () => {
    if (!soundOn || !interacted) return null;
    try {
      audio = audio || new (window.AudioContext || window.webkitAudioContext)();
      if (audio.state === 'suspended') audio.resume();
      return audio;
    } catch (_) { return null; }
  };
  const tone = (freq, { type = 'sine', dur = 0.25, vol = 0.12, slide = 0, delay = 0 } = {}) => {
    const a = ctx(); if (!a) return;
    const t = a.currentTime + delay;
    const o = a.createOscillator(); const g = a.createGain();
    o.type = type; o.frequency.setValueAtTime(freq, t);
    if (slide) o.frequency.exponentialRampToValueAtTime(Math.max(30, freq * slide), t + dur);
    g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(vol, t + 0.01); g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    o.connect(g).connect(a.destination); o.start(t); o.stop(t + dur + 0.02);
  };
  const noise = ({ dur = 0.3, vol = 0.15, from = 2000, to = 200, delay = 0, type = 'lowpass' } = {}) => {
    const a = ctx(); if (!a) return;
    const t = a.currentTime + delay;
    const buffer = a.createBuffer(1, Math.max(1, a.sampleRate * dur), a.sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < data.length; i++) data[i] = (Math.random() * 2 - 1) * (1 - i / data.length);
    const src = a.createBufferSource(); src.buffer = buffer;
    const f = a.createBiquadFilter(); f.type = type; f.frequency.setValueAtTime(from, t); f.frequency.exponentialRampToValueAtTime(Math.max(40, to), t + dur);
    const g = a.createGain(); g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    src.connect(f).connect(g).connect(a.destination); src.start(t);
  };
  const sfx = {
    pop: () => { tone(rand(520, 760), { type: 'triangle', dur: 0.12, vol: 0.09, slide: 0.5 }); },
    tick: () => tone(1800, { type: 'square', dur: 0.025, vol: 0.02 }),
    chime: (f = 880) => { tone(f, { type: 'sine', dur: 0.9, vol: 0.08 }); tone(f * 2, { type: 'sine', dur: 0.6, vol: 0.03, delay: 0.01 }); },
    whoosh: () => noise({ dur: 0.45, vol: 0.1, from: 400, to: 4000, type: 'bandpass' }),
    launch: () => { noise({ dur: 0.6, vol: 0.05, from: 300, to: 3000, type: 'bandpass' }); tone(300, { type: 'sine', dur: 0.6, vol: 0.03, slide: 3 }); },
    boom: (delay = 0) => { noise({ dur: 0.9, vol: 0.22, from: 1200, to: 60, delay }); noise({ dur: 1.4, vol: 0.05, from: 6000, to: 2000, type: 'highpass', delay: delay + 0.05 }); },
    cork: () => { tone(900, { type: 'sine', dur: 0.08, vol: 0.15, slide: 0.3 }); noise({ dur: 0.5, vol: 0.06, from: 5000, to: 1500, type: 'highpass', delay: 0.06 }); },
    flip: () => { noise({ dur: 0.12, vol: 0.07, from: 3000, to: 800, type: 'bandpass' }); },
    scratch: () => noise({ dur: 0.06, vol: 0.03, from: 4000, to: 2500, type: 'highpass' }),
    magic: () => [784, 988, 1175, 1568].forEach((f, i) => tone(f, { type: 'triangle', dur: 0.5, vol: 0.06, delay: i * 0.08 })),
    fanfare: () => [523, 659, 784, 1047, 784, 1047].forEach((f, i) => tone(f, { type: 'sawtooth', dur: 0.22, vol: 0.035, delay: i * 0.12 })),
    bell: () => { [1319, 1568, 1760, 1568].forEach((f, i) => tone(f, { type: 'sine', dur: 0.6, vol: 0.05, delay: i * 0.18 })); },
  };
  const NOTES = [262, 294, 330, 349, 392, 440, 494, 523, 587, 659, 698, 784];

  const soundBtn = root.querySelector('[data-yil-ses]');
  const syncSound = () => {
    soundBtn?.setAttribute('aria-pressed', String(soundOn));
    soundBtn?.setAttribute('aria-label', soundOn ? 'Sesleri kapat' : 'Sesleri aç');
    soundBtn?.classList.toggle('kapali', !soundOn);
  };
  syncSound();
  soundBtn?.addEventListener('click', event => {
    event.stopPropagation();
    soundOn = !soundOn; interacted = true; store.set('yil2-ses', soundOn); syncSound();
    if (soundOn) sfx.chime(1047);
  });
  addEventListener('pointerdown', () => { interacted = true; }, { once: true, capture: true });
  addEventListener('keydown', () => { interacted = true; }, { once: true, capture: true });

  /* ================= Gizli sürprizler ================= */
  const SECRETS = ['yil2027', 'konami', 'ografi', 'kar', 'sabir'];
  const found = new Set(store.get('yil2-sirlar', []).filter(s => SECRETS.includes(s)));
  const secretBox = root.querySelector('[data-yil-sir]');
  const secretCount = root.querySelector('[data-yil-sir-sayi]');
  const syncSecrets = () => {
    if (secretCount) secretCount.textContent = String(found.size);
    secretBox?.classList.toggle('tamam', found.size === SECRETS.length);
  };
  syncSecrets();
  const unlock = (key, message) => {
    const fresh = !found.has(key);
    found.add(key); store.set('yil2-sirlar', [...found]); syncSecrets();
    sfx.magic();
    if (fresh) toast('Gizli sürpriz: ' + message + ' (' + found.size + '/' + SECRETS.length + ')');
    if (fresh && found.size === SECRETS.length) setTimeout(() => { toast('Bütün sürprizleri buldun! Sen gerçek bir kâşifsin ✦'); sfx.fanfare(); showtime(14); goldRain(); }, 900);
  };

  /* ================= Dokunma patlamaları (her yerde, bölüme göre farklı) ================= */
  const layer = document.createElement('div');
  layer.className = 'yil2-katman';
  layer.setAttribute('aria-hidden', 'true');
  document.body.append(layer);
  const SHAPES = {
    hero: ['✦', '✧', '★', '·'],
    sen: ['♥', '✦', '★'],
    topluluk: ['●', '◆', '▲', '■'],
    zaman: ['✺', '✹', '✦'],
    son: ['🎉', '✨', '🥂', '🎊'],
    diger: ['✦', '❄', '★'],
  };
  const COLORS = ['#ffd166', '#ff6fb5', '#7aa8ff', '#06d6a0', '#c77dff', '#ffffff', '#ff5a5f'];
  const sparkle = (x, y, kind = 'diger', count = 12) => {
    if (still) return;
    const shapes = SHAPES[kind] || SHAPES.diger;
    for (let i = 0; i < count; i++) {
      const p = document.createElement('i');
      const angle = (Math.PI * 2 * i) / count + rand(-0.3, 0.3);
      const dist = rand(36, 90);
      p.textContent = pick(shapes);
      p.style.left = x + 'px'; p.style.top = y + 'px';
      p.style.color = pick(COLORS);
      p.style.fontSize = rand(10, 20) + 'px';
      p.style.setProperty('--dx', Math.cos(angle) * dist + 'px');
      p.style.setProperty('--dy', Math.sin(angle) * dist + 'px');
      p.style.setProperty('--r', rand(-200, 200) + 'deg');
      layer.append(p);
      setTimeout(() => p.remove(), 900);
    }
    const ring = document.createElement('b');
    ring.style.left = x + 'px'; ring.style.top = y + 'px';
    layer.append(ring);
    setTimeout(() => ring.remove(), 600);
  };
  const sectionKind = el => {
    if (el.closest('.yil2-hero')) return 'hero';
    if (el.closest('#yil2-sen')) return 'sen';
    if (el.closest('#yil2-topluluk')) return 'topluluk';
    if (el.closest('[data-yil-zaman]')) return 'zaman';
    if (el.closest('[data-yil-son]')) return 'son';
    return 'diger';
  };
  root.addEventListener('pointerdown', event => {
    if (event.button > 0 || event.target.closest('input, [data-yil-kazi]')) return;
    const kind = sectionKind(event.target);
    sparkle(event.clientX, event.clientY, kind, kind === 'son' ? 10 : 12);
    if (!event.target.closest('button, a, [data-yil-havai]')) sfx.pop();
  });

  /* ================= Havai fişek (giriş) ================= */
  const sky = root.querySelector('[data-yil-havai]');
  const hero = root.querySelector('.yil2-hero');
  let rockets = [], sparks = [], skyRunning = false, skyVisible = true, sctx = null, W = 0, H = 0;
  const sizeSky = () => {
    if (!sky) return;
    const r = sky.getBoundingClientRect(); const dpr = Math.min(2, devicePixelRatio || 1);
    W = r.width; H = r.height; sky.width = W * dpr; sky.height = H * dpr;
    sctx = sky.getContext('2d'); sctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  };
  const explode = (x, y, hue = rand(0, 360), big = false) => {
    const n = big ? 120 : 70;
    const style = Math.floor(rand(0, 3)); // 0 küre, 1 halka, 2 kalp
    for (let i = 0; i < n; i++) {
      const a = (Math.PI * 2 * i) / n;
      let sp = style === 1 ? 4.2 : rand(1.2, big ? 6.5 : 5);
      let vx = Math.cos(a) * sp, vy = Math.sin(a) * sp;
      if (style === 2) { const t = a; vx = 16 * Math.pow(Math.sin(t), 3) * 0.28; vy = -(13 * Math.cos(t) - 5 * Math.cos(2 * t) - 2 * Math.cos(3 * t) - Math.cos(4 * t)) * 0.28; }
      sparks.push({ x, y, vx, vy, life: 0, max: rand(55, 85), hue: hue + rand(-20, 20), size: rand(1.4, 2.6), trail: [] });
    }
    sfx.boom();
  };
  const launch = (tx, ty) => {
    if (!sky) return;
    rockets.push({ x: tx + rand(-30, 30), y: H + 10, tx, ty, vy: -rand(8, 11), hue: rand(0, 360) });
    sfx.launch();
    runSky();
  };
  const runSky = () => {
    if (skyRunning || !sctx) return;
    skyRunning = true;
    const frame = () => {
      sctx.globalCompositeOperation = 'destination-out';
      sctx.fillStyle = 'rgba(0,0,0,.22)'; sctx.fillRect(0, 0, W, H);
      sctx.globalCompositeOperation = 'lighter';
      rockets = rockets.filter(r => {
        r.y += r.vy; r.x += (r.tx - r.x) * 0.04; r.vy *= 0.985;
        sctx.fillStyle = `hsl(${r.hue},100%,75%)`; sctx.beginPath(); sctx.arc(r.x, r.y, 2.2, 0, 7); sctx.fill();
        if (r.y <= r.ty || r.vy > -1.5) { explode(r.x, r.y, r.hue, Math.random() < 0.25); return false; }
        return true;
      });
      sparks = sparks.filter(p => {
        p.life++; p.vx *= 0.975; p.vy = p.vy * 0.975 + 0.05; p.x += p.vx; p.y += p.vy;
        const alpha = Math.max(0, 1 - p.life / p.max);
        sctx.fillStyle = `hsla(${p.hue},100%,${60 + 20 * alpha}%,${alpha})`;
        sctx.beginPath(); sctx.arc(p.x, p.y, p.size * (0.6 + alpha * 0.6), 0, 7); sctx.fill();
        return p.life < p.max;
      });
      if ((rockets.length || sparks.length) && skyVisible) requestAnimationFrame(frame);
      else { skyRunning = false; if (!rockets.length && !sparks.length) sctx.clearRect(0, 0, W, H); }
    };
    requestAnimationFrame(frame);
  };
  const showtime = (count = 6) => {
    if (still || !sky) return;
    for (let i = 0; i < count; i++) setTimeout(() => launch(rand(W * 0.15, W * 0.85), rand(H * 0.12, H * 0.45)), i * rand(180, 420));
  };
  if (sky && !still) {
    sizeSky(); addEventListener('resize', sizeSky);
    hero.addEventListener('pointerdown', event => {
      if (event.target.closest('a, button')) return;
      const r = sky.getBoundingClientRect();
      launch(event.clientX - r.left, event.clientY - r.top);
    });
    new IntersectionObserver(([entry]) => { skyVisible = entry.isIntersecting; if (skyVisible && (rockets.length || sparks.length)) runSky(); }).observe(hero);
    setTimeout(() => showtime(3), 900);
    // Arada bir kendiliğinden fişek
    setInterval(() => { if (skyVisible && !document.hidden && Math.random() < 0.6) launch(rand(W * 0.1, W * 0.9), rand(H * 0.1, H * 0.4)); }, 4200);
  }

  /* ================= Geri sayım ================= */
  const counter = root.querySelector('[data-yil-sayac]');
  if (counter) {
    const target = new Date(counter.dataset.hedef).getTime();
    const parts = { gun: counter.querySelector('[data-yil-gun]'), saat: counter.querySelector('[data-yil-saat]'), dk: counter.querySelector('[data-yil-dk]'), sn: counter.querySelector('[data-yil-sn]') };
    let celebrated = false;
    const pad = n => String(n).padStart(2, '0');
    const set = (el, value) => {
      if (!el || el.textContent === value) return;
      el.textContent = value;
      if (!still) { el.classList.remove('cevrildi'); void el.offsetWidth; el.classList.add('cevrildi'); }
    };
    const tickClock = () => {
      const left = target - Date.now();
      if (left <= 0) {
        counter.classList.add('bitti');
        counter.querySelector('small').textContent = 'Mutlu yıllar!';
        set(parts.gun, '20'); set(parts.saat, '27'); set(parts.dk, '✦'); set(parts.sn, '✦');
        if (!celebrated) { celebrated = true; showtime(16); sfx.fanfare(); }
        return;
      }
      const s = Math.floor(left / 1000);
      set(parts.gun, String(Math.floor(s / 86400)));
      set(parts.saat, pad(Math.floor((s % 86400) / 3600)));
      set(parts.dk, pad(Math.floor((s % 3600) / 60)));
      set(parts.sn, pad(s % 60));
      if (left < 11000) { counter.classList.add('son-saniye'); sfx.tick(); }
    };
    tickClock(); setInterval(tickClock, 1000);
  }

  /* ================= Gizli 1: "2026"ya 5 kez dokun → 2027 ================= */
  const digits = root.querySelector('[data-yil-rakam]');
  let digitTaps = 0, digitTimer = 0;
  digits?.addEventListener('click', event => {
    event.stopPropagation();
    digitTaps++; clearTimeout(digitTimer); digitTimer = setTimeout(() => { digitTaps = 0; }, 1600);
    tone(NOTES[Math.min(11, digitTaps * 2)], { type: 'triangle', dur: 0.2, vol: 0.07 });
    digits.classList.remove('titre'); void digits.offsetWidth; digits.classList.add('titre');
    if (digitTaps >= 5) {
      digitTaps = 0;
      const last = digits.lastElementChild;
      if (last && last.textContent === '6') {
        last.classList.add('dondur');
        setTimeout(() => { last.textContent = '7'; }, 260);
        setTimeout(() => { last.classList.remove('dondur'); last.textContent = '6'; }, 6000);
      }
      showtime(8);
      unlock('yil2027', '2027 bir an için geldi!');
    }
  });

  /* ================= Gizli 2: Konami kodu (↑↑↓↓←→←→BA) → altın yağmuru ================= */
  const goldRain = () => {
    if (still) return;
    for (let i = 0; i < 60; i++) {
      const c = document.createElement('i');
      c.className = 'altin';
      c.textContent = pick(['🪙', '✦', '★']);
      c.style.left = rand(0, 100) + 'vw';
      c.style.animationDuration = rand(1.8, 3.4) + 's';
      c.style.animationDelay = rand(0, 1.2) + 's';
      layer.append(c);
      setTimeout(() => c.remove(), 5000);
    }
    sfx.bell();
  };
  const KONAMI = ['ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'b', 'a'];
  let kIndex = 0, typed = '';
  addEventListener('keydown', event => {
    if (event.target.closest?.('input, textarea')) return;
    const key = event.key.length === 1 ? event.key.toLowerCase() : event.key;
    kIndex = key === KONAMI[kIndex] ? kIndex + 1 : (key === KONAMI[0] ? 1 : 0);
    if (kIndex === KONAMI.length) { kIndex = 0; goldRain(); unlock('konami', 'Altın yağmuru!'); }
    /* Gizli 3: klavyeden "ografi" yaz */
    if (key.length === 1) {
      typed = (typed + key).slice(-6);
      if (typed === 'ografi') { typed = ''; showtime(6); sparkle(innerWidth / 2, innerHeight / 2, 'son', 24); unlock('ografi', 'Ografi adını çağırdın!'); }
    }
  });

  /* ================= Gizli 4: kar tanesine dokun (3 tane) ================= */
  let flakes = 0;
  root.querySelectorAll('.yil2-kar i').forEach(flake => {
    flake.addEventListener('pointerdown', event => {
      event.stopPropagation();
      flake.classList.add('yakalandi');
      sfx.chime(rand(1200, 1600));
      sparkle(event.clientX, event.clientY, 'diger', 8);
      setTimeout(() => flake.classList.remove('yakalandi'), 1200);
      if (++flakes === 3) unlock('kar', 'Üç kar tanesi yakaladın!');
    });
  });

  /* ================= Gizli 5: sayfada sabırla 60 sn kal ================= */
  let patience = 0;
  const patienceTimer = setInterval(() => {
    if (document.hidden) return;
    if (++patience >= 60) { clearInterval(patienceTimer); unlock('sabir', 'Bir dakika boyunca yılı seyrettin.'); showtime(4); }
  }, 1000);

  /* ================= Paylaş & kutla & konfeti (kapanış) ================= */
  const finale = root.querySelector('[data-yil-son]');
  const confettiCanvas = root.querySelector('[data-yil-konfeti]');
  let pieces = [], confettiRunning = false;
  const burst = (count = 140) => {
    if (!confettiCanvas || still) return;
    const rect = confettiCanvas.getBoundingClientRect(); const dpr = Math.min(2, devicePixelRatio || 1);
    confettiCanvas.width = rect.width * dpr; confettiCanvas.height = rect.height * dpr;
    const c = confettiCanvas.getContext('2d'); c.setTransform(dpr, 0, 0, dpr, 0, 0);
    for (let i = 0; i < count; i++) {
      const left = i % 2 === 0;
      pieces.push({ x: left ? 0 : rect.width, y: rect.height * 0.8, vx: (left ? 1 : -1) * rand(3, 10), vy: -rand(7, 16), r: rand(4, 9), a: rand(0, 3), va: rand(-0.3, 0.3), c: pick(COLORS), life: 0, shape: i % 3 });
    }
    if (confettiRunning) return;
    confettiRunning = true;
    const tick = () => {
      c.clearRect(0, 0, rect.width, rect.height);
      pieces = pieces.filter(p => p.life < 240 && p.y < rect.height + 30);
      for (const p of pieces) {
        p.life++; p.vy += 0.24; p.vx *= 0.985; p.x += p.vx + Math.sin(p.life / 8); p.y += p.vy; p.a += p.va;
        c.save(); c.translate(p.x, p.y); c.rotate(p.a); c.fillStyle = p.c; c.globalAlpha = Math.max(0, 1 - p.life / 240);
        if (p.shape === 0) c.fillRect(-p.r / 2, -p.r / 4, p.r, p.r / 2);
        else if (p.shape === 1) { c.beginPath(); c.arc(0, 0, p.r / 3, 0, 7); c.fill(); }
        else { c.beginPath(); c.moveTo(0, -p.r / 2); c.lineTo(p.r / 2, p.r / 2); c.lineTo(-p.r / 2, p.r / 2); c.fill(); }
        c.restore();
      }
      if (pieces.length) requestAnimationFrame(tick); else { confettiRunning = false; c.clearRect(0, 0, rect.width, rect.height); }
    };
    requestAnimationFrame(tick);
  };
  root.querySelector('[data-yil-kutla]')?.addEventListener('click', event => {
    sfx.cork(); setTimeout(() => sfx.fanfare(), 150);
    burst(180);
    const b = event.currentTarget; b.classList.remove('patla'); void b.offsetWidth; b.classList.add('patla');
  });
  root.querySelector('[data-yil-paylas]')?.addEventListener('click', async event => {
    const button = event.currentTarget;
    sfx.whoosh();
    const text = button.dataset.metin || document.title;
    const url = button.dataset.url || location.href;
    if (navigator.share) { try { await navigator.share({ title: document.title, text, url }); return; } catch (error) { if (error?.name === 'AbortError') return; } }
    try { await navigator.clipboard.writeText(text + ' ' + url); toast('Paylaşım metni kopyalandı.'); }
    catch (_) { window.ografiToast?.error?.('Kopyalanamadı.'); }
  });

  /* Dilek feneri */
  root.querySelector('[data-yil-dilek]')?.addEventListener('submit', event => {
    event.preventDefault();
    const input = event.currentTarget.querySelector('input');
    const wish = input.value.trim().slice(0, 80);
    if (!wish) return;
    input.value = '';
    sfx.whoosh(); setTimeout(() => sfx.chime(660), 300);
    if (still) { toast('Dileğin gökyüzüne uçtu ✦'); return; }
    const lantern = document.createElement('div');
    lantern.className = 'yil2-fener';
    const r = event.currentTarget.getBoundingClientRect();
    lantern.style.left = (r.left + r.width / 2) + 'px';
    lantern.style.top = r.top + 'px';
    lantern.style.setProperty('--sal', rand(-80, 80) + 'px');
    lantern.innerHTML = '<span class="yil2-fener-govde"></span><span class="yil2-fener-yazi"></span>';
    lantern.querySelector('.yil2-fener-yazi').textContent = wish;
    layer.append(lantern);
    setTimeout(() => lantern.remove(), 7000);
    toast('Dileğin gökyüzüne uçtu ✦');
  });

  if (still || !('IntersectionObserver' in window)) return;
  root.classList.add('js');

  /* ================= Kaydırma ilerlemesi ================= */
  const bar = root.querySelector('[data-yil-ilerleme]');
  const onScroll = () => {
    const rect = root.getBoundingClientRect();
    const total = rect.height - innerHeight;
    const progress = Math.min(1, Math.max(0, -rect.top / Math.max(1, total)));
    bar?.style.setProperty('--p', progress.toFixed(4));
  };
  addEventListener('scroll', () => requestAnimationFrame(onScroll), { passive: true });
  onScroll();

  /* ================= Akan sayılar ================= */
  const countUp = el => {
    const target = Number(el.dataset.yilSay);
    if (!Number.isFinite(target) || target <= 0) return;
    const start = performance.now();
    const duration = Math.min(2400, 900 + Math.log10(target + 1) * 380);
    let lastShown = -1, ticks = 0;
    el.closest('.yil2-yuz, .yil2-rakam')?.classList.add('sayiyor');
    const step = now => {
      const t = Math.min(1, (now - start) / duration);
      const v = Math.round(target * (1 - Math.pow(1 - t, 4)));
      el.textContent = fmt.format(v);
      if (v !== lastShown && ++ticks % 3 === 0 && t < 0.9) sfx.tick();
      lastShown = v;
      if (t < 1) requestAnimationFrame(step);
      else { el.closest('.yil2-yuz, .yil2-rakam')?.classList.remove('sayiyor'); el.classList.add('vardi'); sfx.chime(rand(880, 1320)); }
    };
    el.textContent = '0';
    requestAnimationFrame(step);
  };
  const countText = el => {
    const text = el.textContent.trim();
    const match = text.match(/^(\D*)([\d.,]+)(.*)$/);
    if (!match) return;
    const target = Number(match[2].replace(/\./g, '').replace(',', '.'));
    if (!Number.isFinite(target) || target <= 0 || target > 1e12) return;
    const decimals = (match[2].split(',')[1] || '').length;
    const local = new Intl.NumberFormat('tr-TR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    const start = performance.now();
    const step = now => {
      const t = Math.min(1, (now - start) / 1400);
      const value = target * (1 - Math.pow(1 - t, 4));
      el.textContent = match[1] + (t < 1 ? local.format(decimals ? value : Math.round(value)) : match[2]) + match[3];
      if (t < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };

  const seen = new IntersectionObserver(entries => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      const el = entry.target;
      el.classList.add('gorundu');
      el.querySelectorAll('[data-yil-say]').forEach(countUp);
      el.querySelectorAll('[data-yil-say-metin]').forEach(countText);
      if (el.matches('[data-yil-isik]')) { setTimeout(() => sfx.chime(pick([1047, 1175, 1319, 1568])), 200); }
      if (el.matches('[data-yil-son]')) setTimeout(() => { burst(130); sfx.cork(); }, 350);
      if (el.matches('.yil2-unvan')) sfx.whoosh();
      seen.unobserve(el);
    }
  }, { threshold: 0.2, rootMargin: '0px 0px -8% 0px' });
  root.querySelectorAll('.yil2-gor').forEach(el => seen.observe(el));

  /* ================= Kazı-kazan unvan ================= */
  const title = root.querySelector('[data-yil-unvan]');
  const scratch = root.querySelector('[data-yil-kazi]');
  if (title && scratch) {
    const label = root.querySelector('[data-yil-kazi-yazi]');
    let sc = null, scratched = 0, done = false, drawing = false, lastSound = 0;
    const paint = () => {
      const r = title.getBoundingClientRect(); const dpr = Math.min(2, devicePixelRatio || 1);
      scratch.width = r.width * dpr; scratch.height = r.height * dpr;
      sc = scratch.getContext('2d'); sc.setTransform(dpr, 0, 0, dpr, 0, 0);
      const g = sc.createLinearGradient(0, 0, r.width, r.height);
      g.addColorStop(0, '#c9a227'); g.addColorStop(0.3, '#f5e08a'); g.addColorStop(0.55, '#b8860b'); g.addColorStop(1, '#f2d16b');
      sc.fillStyle = g; sc.fillRect(0, 0, r.width, r.height);
      for (let i = 0; i < 160; i++) { sc.fillStyle = `rgba(255,255,255,${rand(0.05, 0.35)})`; sc.fillRect(rand(0, r.width), rand(0, r.height), 2, 2); }
    };
    paint();
    const reveal = () => {
      if (done) return; done = true;
      scratch.classList.add('bitti'); label?.classList.add('bitti');
      sfx.magic(); setTimeout(() => sfx.fanfare(), 250);
      const r = title.getBoundingClientRect();
      sparkle(r.left + r.width / 2, r.top + r.height / 2, 'sen', 26);
    };
    const scrape = event => {
      if (!drawing || done) return;
      const r = scratch.getBoundingClientRect();
      const x = event.clientX - r.left, y = event.clientY - r.top;
      sc.globalCompositeOperation = 'destination-out';
      sc.beginPath(); sc.arc(x, y, 22, 0, 7); sc.fill();
      scratched++;
      if (performance.now() - lastSound > 70) { sfx.scratch(); lastSound = performance.now(); }
      if (scratched > 38) reveal();
    };
    scratch.addEventListener('pointerdown', event => { drawing = true; interacted = true; scratch.setPointerCapture?.(event.pointerId); label?.classList.add('bitti'); scrape(event); });
    scratch.addEventListener('pointermove', scrape);
    scratch.addEventListener('pointerup', () => { drawing = false; });
    scratch.addEventListener('pointercancel', () => { drawing = false; });
    scratch.addEventListener('dblclick', reveal);
    addEventListener('resize', () => { if (!done) { paint(); } });
  }

  /* ================= Çevrilen kartlar ================= */
  root.querySelectorAll('[data-yil-cevir]').forEach(card => {
    card.addEventListener('click', event => {
      card.classList.toggle('cevrik');
      sfx.flip();
      const r = card.getBoundingClientRect();
      sparkle(event.clientX || r.left + r.width / 2, event.clientY || r.top + r.height / 2, 'sen', 6);
    });
  });

  /* ================= Eğilen kartlar (topluluk) ================= */
  root.querySelectorAll('[data-yil-egim]').forEach(card => {
    card.addEventListener('pointermove', event => {
      const r = card.getBoundingClientRect();
      const px = (event.clientX - r.left) / r.width - 0.5, py = (event.clientY - r.top) / r.height - 0.5;
      card.style.setProperty('--rx', (-py * 14).toFixed(2) + 'deg');
      card.style.setProperty('--ry', (px * 14).toFixed(2) + 'deg');
      card.style.setProperty('--gx', ((px + 0.5) * 100).toFixed(1) + '%');
      card.style.setProperty('--gy', ((py + 0.5) * 100).toFixed(1) + '%');
    });
    card.addEventListener('pointerleave', () => { card.style.removeProperty('--rx'); card.style.removeProperty('--ry'); });
    card.addEventListener('click', () => { card.classList.remove('zipla'); void card.offsetWidth; card.classList.add('zipla'); tone(pick(NOTES) * 2, { type: 'triangle', dur: 0.3, vol: 0.06 }); });
  });

  /* ================= Çalınabilen aylık ritim ================= */
  const bars = [...root.querySelectorAll('[data-yil-nota]')];
  bars.forEach(barEl => {
    barEl.addEventListener('click', () => {
      const i = Number(barEl.dataset.yilNota) || 0;
      const ratio = Number(barEl.dataset.oran) || 0;
      tone(NOTES[i], { type: 'triangle', dur: 0.35 + ratio * 0.4, vol: 0.05 + ratio * 0.07 });
      barEl.classList.remove('caldi'); void barEl.offsetWidth; barEl.classList.add('caldi');
    });
  });
  const rhythm = root.querySelector('.yil2-aylar');
  if (rhythm && bars.length) {
    new IntersectionObserver(([entry], obs) => {
      if (!entry.isIntersecting) return;
      obs.disconnect();
      bars.forEach((barEl, i) => setTimeout(() => {
        const ratio = Number(barEl.dataset.oran) || 0;
        if (ratio > 0) tone(NOTES[i], { type: 'triangle', dur: 0.25, vol: 0.03 + ratio * 0.05 });
        barEl.classList.add('caldi');
      }, 300 + i * 110));
    }, { threshold: 0.5 }).observe(rhythm);
  }

  /* ================= Hediye kutusu ================= */
  const gift = root.querySelector('[data-yil-hediye]');
  gift?.querySelector('[data-yil-kutu]')?.addEventListener('click', event => {
    if (gift.classList.contains('acik')) return;
    gift.classList.add('salla');
    sfx.flip();
    setTimeout(() => {
      gift.classList.remove('salla'); gift.classList.add('acik');
      sfx.cork(); setTimeout(() => sfx.magic(), 120);
      const r = gift.getBoundingClientRect();
      sparkle(r.left + r.width / 2, r.top + r.height / 2, 'son', 22);
      gift.querySelector('[data-yil-hediye-ic]')?.focus({ preventScroll: true });
    }, 650);
  });

  /* ================= Yılbaşı ışıkları (zaman çizgisi) ================= */
  const line = root.querySelector('[data-yil-cizgi]');
  const timeline = root.querySelector('[data-yil-zaman]');
  if (line && timeline) {
    let frame = 0;
    const update = () => {
      const rect = timeline.getBoundingClientRect();
      const progress = Math.min(1, Math.max(0, (innerHeight * 0.75 - rect.top) / rect.height));
      line.style.setProperty('--ilerleme', progress.toFixed(3));
    };
    addEventListener('scroll', () => { cancelAnimationFrame(frame); frame = requestAnimationFrame(update); }, { passive: true });
    update();
    timeline.querySelectorAll('[data-yil-isik]').forEach((item, i) => {
      item.addEventListener('click', () => { item.classList.remove('parla'); void item.offsetWidth; item.classList.add('parla'); sfx.chime([1047, 1175, 1319, 1568, 1760][i % 5]); });
    });
  }

  /* "Hikâyeyi başlat": yumuşak kaydırma + ses */
  root.querySelector('[data-yil-baslat]')?.addEventListener('click', event => {
    const target = document.querySelector(event.currentTarget.getAttribute('href'));
    if (!target) return;
    event.preventDefault();
    sfx.whoosh();
    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
})();
