/* 2026 yıl özeti hareketleri (yil.css): kaydırınca belirme, sayıların akarak artması, zaman çizgisinin dolması,
   kapanışta konfeti ve paylaşma. Hareket azaltma tercihinde yalnız paylaşma çalışır. */
(() => {
  'use strict';
  const root = document.querySelector('[data-yil]');
  if (!root) return;
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fmt = new Intl.NumberFormat('tr-TR');

  /* Sayılar: 0'dan gerçek değere akar */
  const countUp = el => {
    const target = Number(el.dataset.yilSay);
    if (!Number.isFinite(target) || target <= 0) return;
    const start = performance.now();
    const duration = Math.min(2200, 900 + Math.log10(target + 1) * 350);
    const step = now => {
      const t = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - t, 4);
      el.textContent = fmt.format(Math.round(target * eased));
      if (t < 1) requestAnimationFrame(step);
    };
    el.textContent = '0';
    requestAnimationFrame(step);
  };
  /* Yöneticinin yazdığı "1.200+" gibi değerler: sayı kısmı akar, ek aynen kalır */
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

  /* Konfeti */
  const canvas = root.querySelector('[data-yil-konfeti]');
  let pieces = [];
  let running = false;
  const colors = ['#ffd36e', '#ff6fb5', '#7aa8ff', '#9cf2d4', '#c89bff', '#ffffff'];
  const burst = (count = 140) => {
    if (!canvas || still) return;
    const rect = canvas.getBoundingClientRect();
    const dpr = Math.min(2, devicePixelRatio || 1);
    canvas.width = rect.width * dpr;
    canvas.height = rect.height * dpr;
    const ctx = canvas.getContext('2d');
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    for (let i = 0; i < count; i++) {
      const fromLeft = i % 2 === 0;
      pieces.push({
        x: fromLeft ? 0 : rect.width, y: rect.height * 0.75,
        vx: (fromLeft ? 1 : -1) * (3 + Math.random() * 7), vy: -(7 + Math.random() * 9),
        r: 4 + Math.random() * 5, a: Math.random() * Math.PI, va: (Math.random() - 0.5) * 0.3,
        c: colors[i % colors.length], life: 0,
      });
    }
    if (running) return;
    running = true;
    const tick = () => {
      ctx.clearRect(0, 0, rect.width, rect.height);
      pieces = pieces.filter(p => p.life < 220 && p.y < rect.height + 20);
      for (const p of pieces) {
        p.life++; p.vy += 0.22; p.vx *= 0.985; p.x += p.vx; p.y += p.vy; p.a += p.va;
        ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.a);
        ctx.fillStyle = p.c; ctx.globalAlpha = Math.max(0, 1 - p.life / 220);
        ctx.fillRect(-p.r / 2, -p.r / 4, p.r, p.r / 2);
        ctx.restore();
      }
      if (pieces.length) requestAnimationFrame(tick);
      else { running = false; ctx.clearRect(0, 0, rect.width, rect.height); }
    };
    requestAnimationFrame(tick);
  };

  root.querySelector('[data-yil-kutla]')?.addEventListener('click', () => burst(160));
  root.querySelector('[data-yil-paylas]')?.addEventListener('click', async event => {
    const button = event.currentTarget;
    const text = button.dataset.metin || document.title;
    const url = button.dataset.url || location.href;
    if (navigator.share) {
      try { await navigator.share({ title: document.title, text, url }); return; } catch (error) { if (error?.name === 'AbortError') return; }
    }
    try {
      await navigator.clipboard.writeText(text + ' ' + url);
      window.ografiToast?.success?.('Paylaşım metni kopyalandı.');
    } catch (_) {
      window.ografiToast?.error?.('Kopyalanamadı.');
    }
  });

  if (still || !('IntersectionObserver' in window)) return;
  root.classList.add('js');

  const seen = new IntersectionObserver(entries => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      const el = entry.target;
      el.classList.add('gorundu');
      el.querySelectorAll('[data-yil-say]').forEach(countUp);
      el.querySelectorAll('[data-yil-say-metin]').forEach(countText);
      if (el.matches('[data-yil-son]')) setTimeout(() => burst(120), 350);
      seen.unobserve(el);
    }
  }, { threshold: 0.18, rootMargin: '0px 0px -8% 0px' });
  root.querySelectorAll('.yil2-gor').forEach(el => seen.observe(el));

  /* Zaman çizgisi okundukça dolar */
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
  }
})();
