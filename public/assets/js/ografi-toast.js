(() => {
  'use strict';
  if (window.ografiToast) return;
  const icons = {
    success: '<circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/>',
    warning: '<path d="M10.3 3.9 2.7 17a2 2 0 0 0 1.7 3h15.2a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 3h.01"/>',
    error: '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/>',
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>'
  };
  const svg = paths => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + paths + '</svg>';
  function stack() {
    let root = document.getElementById('ografi-toast-stack');
    if (!root) {
      root = document.createElement('div');
      root.id = 'ografi-toast-stack';
      root.className = 'ografi-toast-stack';
      document.body.append(root);
    }
    return root;
  }
  function show(message, options = {}) {
    if (message == null || !String(message).trim()) return;
    if (!document.body) {
      document.addEventListener('DOMContentLoaded', () => show(message, options), { once: true });
      return;
    }
    const kind = Object.hasOwn(icons, options.type) ? options.type : 'info';
    const requested = Number(options.duration ?? 5000);
    const duration = Number.isFinite(requested) ? Math.max(3000, Math.min(30000, requested)) : 5000;
    const root = stack();
    const text = String(message);
    const duplicate = [...root.children].find(el => el.dataset.kind === kind && el.querySelector('.ografi-toast-message')?.textContent === text && !el.classList.contains('is-leaving'));
    if (duplicate) return;
    const toast = document.createElement('div');
    toast.className = 'ografi-toast';
    toast.dataset.kind = kind;
    toast.style.setProperty('--toast-duration', duration + 'ms');
    const icon = document.createElement('span');
    icon.className = 'ografi-toast-icon';
    icon.innerHTML = svg(icons[kind]);
    const label = document.createElement('span');
    label.className = 'ografi-toast-message';
    label.setAttribute('role', kind === 'error' || kind === 'warning' ? 'alert' : 'status');
    label.setAttribute('aria-atomic', 'true');
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'ografi-toast-close';
    close.setAttribute('aria-label', 'Bildirimi kapat');
    close.innerHTML = svg('<path d="m7 7 10 10M17 7 7 17"/>');
    const progress = document.createElement('span');
    progress.className = 'ografi-toast-progress';
    progress.setAttribute('aria-hidden', 'true');
    let removed = false;
    let timer = null;
    let remaining = duration;
    let started = 0;
    let hovered = false;
    let focused = false;
    function dismiss() {
      if (removed) return;
      removed = true;
      window.clearTimeout(timer);
      toast.classList.add('is-leaving');
      window.setTimeout(() => toast.remove(), 180);
    }
    function resume() {
      if (removed || hovered || focused || timer !== null) return;
      toast.classList.remove('is-paused');
      started = performance.now();
      timer = window.setTimeout(dismiss, remaining);
    }
    function pause() {
      if (timer === null || removed) return;
      toast.classList.add('is-paused');
      window.clearTimeout(timer);
      timer = null;
      remaining = Math.max(0, remaining - (performance.now() - started));
    }
    close.addEventListener('click', dismiss);
    toast.addEventListener('pointerenter', event => {
      if (event.pointerType === 'touch') return;
      hovered = true;
      pause();
    });
    toast.addEventListener('pointerleave', () => { hovered = false; resume(); });
    toast.addEventListener('focusin', () => { focused = true; pause(); });
    toast.addEventListener('focusout', event => {
      if (toast.contains(event.relatedTarget)) return;
      focused = false;
      resume();
    });
    toast.append(icon, label, close, progress);
    root.append(toast);
    label.textContent = text;
    resume();
    return dismiss;
  }
  window.ografiToast = Object.assign(show, {
    success: (message, options) => show(message, { ...options, type: 'success' }),
    warning: (message, options) => show(message, { ...options, type: 'warning' }),
    error: (message, options) => show(message, { ...options, type: 'error' }),
    info: (message, options) => show(message, { ...options, type: 'info' })
  });
  function flash() {
    document.querySelectorAll('[data-ografi-toast-flash]').forEach(el => {
      const message = el.textContent.trim();
      if (!message) return;
      // Uzun mesajlar okunabilsin: ~15 karakter/sn, en az 5 sn (üst sınır show() içinde 30 sn).
      show(message, { type: el.dataset.ografiToastFlash, duration: Math.max(5000, message.length * 65) });
      el.hidden = true;
      el.style.display = 'none';
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', flash, { once: true });
  else flash();
})();
