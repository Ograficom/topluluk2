/*
 * 18+ kapağı (posts._media'daki .sansur): Enes'in örneğindeki gibi bulanık görselin üstünde kıpırdayan kıvılcımlar,
 * kapağa ya da Göster'e basınca yumuşakça açılır. Kıvılcımlar yalnız ekrandaki kapaklarda çizilir; hareketi azalt
 * ayarında durur. Sonsuz kaydırmayla gelen kartlar da kendiliğinden kapak alır.
 */
(() => {
  'use strict';
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  const covers = new Map();
  const running = new Set();
  let frame = 0;
  let last = 0;

  const seen = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
    for (const entry of entries) {
      const state = covers.get(entry.target);
      if (!state) continue;
      if (entry.isIntersecting) running.add(state);
      else running.delete(state);
    }
    start();
  }, {rootMargin: '120px'}) : null;

  const sizes = 'ResizeObserver' in window ? new ResizeObserver(entries => {
    for (const entry of entries) {
      const state = covers.get(entry.target);
      if (state) fit(state);
    }
  }) : null;

  // Yumuşak kenarlı, hafif parlayan nokta: bir kez çizilir, her kıvılcımda ölçeklenip basılır (arc'tan hızlı).
  const SPRITE = 32;
  const sprite = (() => {
    const c = document.createElement('canvas');
    c.width = c.height = SPRITE;
    const g = c.getContext('2d');
    if (!g) return null;
    const half = SPRITE / 2;
    const glow = g.createRadialGradient(half, half, 0, half, half, half);
    glow.addColorStop(0, 'rgba(255,255,255,1)');
    glow.addColorStop(0.3, 'rgba(255,255,255,.92)');
    glow.addColorStop(0.55, 'rgba(255,255,255,.32)');
    glow.addColorStop(1, 'rgba(255,255,255,0)');
    g.fillStyle = glow;
    g.fillRect(0, 0, SPRITE, SPRITE);
    return c;
  })();

  // Çoğu ince, azı iri kıvılcım; her biri kendi yönünde hafifçe dönerek süzülür, doğar, parlar, söner.
  function spark(state, fresh) {
    const life = 0.9 + Math.random() * 1.6;
    const speed = 5 + Math.random() * 13;
    return {
      x: Math.random() * state.w,
      y: Math.random() * state.h,
      angle: Math.random() * Math.PI * 2,
      turn: (Math.random() - 0.5) * 1.2,
      speed,
      d: 2.4 + 3.2 * Math.pow(Math.random(), 2.4),
      flicker: 6 + Math.random() * 8,
      phase: Math.random() * Math.PI * 2,
      life,
      age: fresh ? Math.random() * life : 0,
    };
  }

  function fit(state) {
    const box = state.cover.getBoundingClientRect();
    if (!box.width || !box.height) return;
    const ratio = Math.min(window.devicePixelRatio || 1, 2);
    state.w = box.width;
    state.h = box.height;
    state.canvas.width = Math.round(box.width * ratio);
    state.canvas.height = Math.round(box.height * ratio);
    state.ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    const count = Math.min(4200, Math.round((box.width * box.height) / 85));
    state.sparks = Array.from({length: count}, () => spark(state, true));
    draw(state, 0);
  }

  function draw(state, dt) {
    const {ctx, sparks} = state;
    ctx.clearRect(0, 0, state.w, state.h);
    if (!sprite) return;
    for (let i = 0; i < sparks.length; i++) {
      let s = sparks[i];
      s.age += dt;
      if (s.age >= s.life) s = sparks[i] = spark(state, false);
      s.angle += s.turn * dt;
      s.x += Math.cos(s.angle) * s.speed * dt;
      s.y += Math.sin(s.angle) * s.speed * dt;
      const t = s.age / s.life;
      const twinkle = 0.78 + 0.22 * Math.sin(s.phase + s.age * s.flicker);
      ctx.globalAlpha = Math.pow(Math.sin(Math.PI * t), 0.7) * twinkle * 0.9;
      ctx.drawImage(sprite, s.x - s.d / 2, s.y - s.d / 2, s.d, s.d);
    }
    ctx.globalAlpha = 1;
  }

  function tick(now) {
    const dt = last ? Math.min(0.05, (now - last) / 1000) : 0;
    last = now;
    for (const state of running) {
      if (!state.cover.isConnected) {
        forget(state.cover);
        continue;
      }
      draw(state, dt);
    }
    frame = running.size && !reduce.matches ? requestAnimationFrame(tick) : 0;
    if (!frame) last = 0;
  }

  function start() {
    if (!frame && running.size && !reduce.matches && !document.hidden) frame = requestAnimationFrame(tick);
  }

  function setup(cover) {
    if (covers.has(cover)) return;
    const canvas = document.createElement('canvas');
    canvas.setAttribute('aria-hidden', 'true');
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    // Kıvılcımlar bulanık arka planın (.sansur-arka) üstünde, yazının altında.
    const back = cover.querySelector(':scope > .sansur-arka');
    if (back) back.after(canvas);
    else cover.prepend(canvas);
    cover.classList.add('kivilcimli');
    const state = {cover, canvas, ctx, sparks: [], w: 1, h: 1};
    covers.set(cover, state);
    fit(state);
    if (seen) seen.observe(cover);
    if (sizes) sizes.observe(cover);
  }

  function forget(cover) {
    const state = covers.get(cover);
    if (!state) return;
    running.delete(state);
    covers.delete(cover);
    if (seen) seen.unobserve(cover);
    if (sizes) sizes.unobserve(cover);
  }

  function reveal(cover) {
    if (cover.classList.contains('aciliyor')) return;
    cover.classList.add('aciliyor');
    cover.parentElement?.querySelectorAll('[data-sansur-gizli]').forEach(el => {
      el.removeAttribute('tabindex');
      el.removeAttribute('aria-hidden');
      el.removeAttribute('data-sansur-gizli');
    });
    const done = () => {
      forget(cover);
      cover.remove();
    };
    if (reduce.matches) done();
    else window.setTimeout(done, 360);
  }

  // Kapağın her yeri açar; app.js'teki anında kaldırmanın yerine yumuşak açılış (yakalama aşamasında, ondan önce).
  document.addEventListener('click', event => {
    const cover = event.target.closest?.('.sansur[data-censored]');
    if (!cover) return;
    event.preventDefault();
    event.stopPropagation();
    reveal(cover);
  }, true);

  document.addEventListener('visibilitychange', () => {
    if (document.hidden && frame) {
      cancelAnimationFrame(frame);
      frame = 0;
      last = 0;
    } else {
      start();
    }
  });

  const scan = root => {
    if (root.matches?.('.sansur[data-censored]')) setup(root);
    root.querySelectorAll?.('.sansur[data-censored]').forEach(setup);
  };
  scan(document);
  new MutationObserver(records => {
    for (const record of records) record.addedNodes.forEach(node => node.nodeType === 1 && scan(node));
  }).observe(document.body, {childList: true, subtree: true});
})();
