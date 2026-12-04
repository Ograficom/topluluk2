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

  function spark(state, fresh) {
    const life = 1.1 + Math.random() * 2.6;
    return {
      x: Math.random() * state.w,
      y: Math.random() * state.h,
      vx: (Math.random() - 0.5) * 16,
      vy: (Math.random() - 0.5) * 16,
      r: 0.45 + Math.random() * Math.random() * 1.3,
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
    const count = Math.min(1800, Math.round((box.width * box.height) / 150));
    state.sparks = Array.from({length: count}, () => spark(state, true));
    draw(state, 0);
  }

  function draw(state, dt) {
    const {ctx, sparks} = state;
    ctx.clearRect(0, 0, state.w, state.h);
    ctx.fillStyle = '#fff';
    for (let i = 0; i < sparks.length; i++) {
      let s = sparks[i];
      s.age += dt;
      if (s.age >= s.life) s = sparks[i] = spark(state, false);
      s.x += s.vx * dt;
      s.y += s.vy * dt;
      ctx.globalAlpha = Math.sin(Math.PI * (s.age / s.life)) * 0.92;
      ctx.beginPath();
      ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
      ctx.fill();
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
    cover.prepend(canvas);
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
