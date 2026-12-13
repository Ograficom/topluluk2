/* Yazı özellikleri (bkz. ozellikler.css). Her bölüm yalnız kendi işaretli öğesi sayfada varsa çalışır. */
(() => {
  'use strict';

  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  const reduceMotion = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

  // ---- Okuma ilerleme çubuğu: yazı (article.makale) içinde ne kadar ilerlendiği ----
  const initProgress = () => {
    const holder = document.querySelector('[data-r6-okuma-cubugu]');
    const bar = holder?.querySelector('i');
    const article = document.querySelector('article.makale');
    if (!bar || !article) return;
    // Dönüşüm (transform) taşıyan bir üst öğe "fixed" konumu bozmasın diye çubuk gövdeye taşınır.
    if (holder.parentElement !== document.body) document.body.append(holder);
    let frame = 0;
    const update = () => {
      frame = 0;
      const rect = article.getBoundingClientRect();
      const total = rect.height - window.innerHeight;
      const ratio = total <= 0 ? (rect.top <= 0 ? 1 : 0) : Math.min(1, Math.max(0, -rect.top / total));
      bar.style.transform = `scaleX(${ratio.toFixed(4)})`;
    };
    const schedule = () => { if (!frame) frame = requestAnimationFrame(update); };
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
    update();
  };

  // ---- Yazı penceresi: yayın zamanı ve seri seçimi (form sayfada ya da "Yaz" penceresinde olabilir) ----
  const syncPublishMode = group => {
    const form = group.closest('form');
    const mode = group.querySelector('input[name="publish_mode"]:checked')?.value || 'now';
    // Her sekmenin paneli: yalnız seçilen görünür.
    group.querySelectorAll('[data-r6-yayin-panel]').forEach(panel => {
      const active = panel.dataset.r6YayinPanel === mode;
      if (active && panel.hidden) {
        panel.hidden = false;
        panel.classList.remove('r6-yayin-giris');
        void panel.offsetWidth;
        panel.classList.add('r6-yayin-giris');
      } else if (!active) {
        panel.hidden = true;
      }
    });
    const dateInput = group.querySelector('[data-r6-yayin-tarih] input[type="datetime-local"]');
    if (dateInput) {
      dateInput.disabled = mode !== 'schedule';
      dateInput.required = mode === 'schedule';
      // Boş tarih bırakılmasın: bir saat sonrası önerilir.
      if (mode === 'schedule' && !dateInput.value) dateInput.value = group.querySelector('[data-r6-yayin-tarih]')?.dataset.r6YayinOneri || '';
    }
    // Ortak yazar daveti yalnız hemen yayında gönderilebilir: diğer sekmelerde alan gizlenir ve gönderilmez.
    const coauthors = form?.querySelector('[data-r6-yalniz-hemen]');
    if (coauthors) {
      coauthors.hidden = mode !== 'now';
      coauthors.querySelectorAll('input, select, textarea').forEach(input => { input.disabled = mode !== 'now'; });
    }
    group.querySelectorAll('[data-r6-ortak-not]').forEach(note => { note.hidden = !coauthors; });
    const button = form?.querySelector('.repost-publish-btn');
    if (button && !form.hasAttribute('aria-busy')) {
      const label = { now: group.dataset.r6DugmeYayinla, schedule: group.dataset.r6DugmeZamanla, draft: group.dataset.r6DugmeTaslak }[mode];
      if (label) button.textContent = label;
    }
  };
  document.addEventListener('click', event => {
    const quick = event.target.closest?.('[data-r6-yayin-hizli]');
    if (!quick) return;
    const box = quick.closest('[data-r6-yayin-tarih]');
    const input = box?.querySelector('input[type="datetime-local"]');
    if (!input) return;
    input.value = quick.dataset.r6YayinHizli;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
    box.querySelectorAll('[data-r6-yayin-hizli]').forEach(button => button.classList.toggle('secili', button === quick));
  });
  document.addEventListener('input', event => {
    const input = event.target.closest?.('[data-r6-yayin-tarih] input[type="datetime-local"]');
    if (!input) return;
    input.closest('[data-r6-yayin-tarih]').querySelectorAll('[data-r6-yayin-hizli]').forEach(button => button.classList.toggle('secili', button.dataset.r6YayinHizli === input.value));
  });
  document.addEventListener('change', event => {
    const radio = event.target.closest?.('[data-r6-yayin-zamani] input[name="publish_mode"]');
    if (radio) {
      const group = radio.closest('[data-r6-yayin-zamani]');
      syncPublishMode(group);
      if (radio.value === 'schedule') group.querySelector('[data-r6-yayin-tarih] input')?.focus({ preventScroll: true });
      return;
    }
    const select = event.target.closest?.('[data-r6-seri-select]');
    if (select) {
      const box = select.closest('[data-r6-seri-secim]');
      const input = box?.querySelector('[data-r6-seri-yeni]');
      const isNew = !!select.selectedOptions[0]?.hasAttribute('data-r6-yeni-seri');
      if (input) {
        input.hidden = !isNew;
        input.disabled = !isNew;
        if (isNew) input.focus({ preventScroll: true });
        else input.value = '';
      }
    }
  });
  // ---- Yazı penceresi: anket düzenleyici ----
  const pollPanel = from => from.closest('form')?.querySelector('[data-r6-anket-duzen]') || document.querySelector('[data-r6-anket-duzen]');
  const syncPollRows = panel => {
    const rows = panel.querySelectorAll('[data-r6-anket-satir]');
    rows.forEach((row, index) => {
      const input = row.querySelector('input');
      if (input) {
        input.placeholder = `Seçenek ${index + 1}`;
        input.setAttribute('aria-label', `Seçenek ${index + 1}`);
      }
      const remove = row.querySelector('[data-r6-anket-sil]');
      if (remove) remove.hidden = rows.length <= 2;
    });
    const add = panel.querySelector('[data-r6-anket-ekle]');
    if (add) add.hidden = rows.length >= 4;
  };
  const setPollOpen = (panel, open, toggle) => {
    panel.hidden = !open;
    const enabled = panel.querySelector('[data-r6-anket-acik]');
    if (enabled) enabled.value = open ? '1' : '0';
    const remove = panel.querySelector('[data-r6-anket-kaldir-girdi]');
    if (remove) remove.value = open ? '0' : '1';
    (toggle || panel.closest('form')?.querySelector('[data-r6-anket-ac]'))?.setAttribute('aria-expanded', String(open));
  };
  document.addEventListener('click', event => {
    const toggle = event.target.closest?.('[data-r6-anket-ac]');
    if (toggle) {
      const panel = pollPanel(toggle);
      if (!panel) return;
      const open = panel.hidden;
      setPollOpen(panel, open, toggle);
      if (open) {
        panel.scrollIntoView?.({ block: 'nearest', behavior: reduceMotion() ? 'auto' : 'smooth' });
        panel.querySelector('[data-r6-anket-satir] input, .r6-anket-girdi')?.focus({ preventScroll: true });
      }
      return;
    }
    const close = event.target.closest?.('[data-r6-anket-kaldir]');
    if (close) {
      const panel = close.closest('[data-r6-anket-duzen]');
      if (panel) setPollOpen(panel, false);
      return;
    }
    const add = event.target.closest?.('[data-r6-anket-ekle]');
    if (add) {
      const panel = add.closest('[data-r6-anket-duzen]');
      const list = panel?.querySelector('[data-r6-anket-secenekler]');
      const rows = list?.querySelectorAll('[data-r6-anket-satir]');
      if (!list || !rows?.length || rows.length >= 4) return;
      const row = rows[rows.length - 1].cloneNode(true);
      const input = row.querySelector('input');
      if (input) input.value = '';
      list.append(row);
      syncPollRows(panel);
      input?.focus();
      return;
    }
    const remove = event.target.closest?.('[data-r6-anket-sil]');
    if (remove) {
      const panel = remove.closest('[data-r6-anket-duzen]');
      const rows = panel?.querySelectorAll('[data-r6-anket-satir]');
      if (!panel || !rows || rows.length <= 2) return;
      remove.closest('[data-r6-anket-satir]')?.remove();
      syncPollRows(panel);
    }
  });

  const initComposer = root => {
    root.querySelectorAll?.('[data-r6-yayin-zamani]').forEach(group => {
      if (group.dataset.r6Hazir) return;
      group.dataset.r6Hazir = '1';
      syncPublishMode(group);
    });
  };
  // "Yaz" penceresi formu sonradan ekler.
  new MutationObserver(records => {
    for (const record of records) record.addedNodes.forEach(node => { if (node.nodeType === 1) initComposer(node); });
  }).observe(document.documentElement, { childList: true, subtree: true });

  // ---- Onay isteyen formlar: <form data-r6-onay="Silinsin mi?"> ----
  document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-r6-onay')) return;
    if (!window.confirm(form.dataset.r6Onay || 'Emin misin?')) {
      event.preventDefault();
      event.stopImmediatePropagation();
    }
  }, true);

  // ---- Anket: oy sayfa yenilenmeden gönderilir, sonuçlar aynı yerde açılır ----
  document.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-r6-anket-form]') || event.defaultPrevented) return;
    const submitter = event.submitter;
    if (!submitter?.value) return;
    event.preventDefault();
    const section = form.closest('[data-r6-anket]');
    const buttons = Array.from(form.querySelectorAll('button'));
    if (buttons.some(button => button.disabled)) return;
    buttons.forEach(button => { button.disabled = true; });
    const body = new FormData(form);
    body.set('option', submitter.value);
    try {
      const response = await fetch(form.action, {
        method: 'POST', body, credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
      });
      const data = await response.json().catch(() => null);
      if (!response.ok || !data?.html) throw new Error(data?.message || 'Oy kaydedilemedi.');
      const template = document.createElement('template');
      template.innerHTML = data.html.trim();
      const fresh = template.content.firstElementChild;
      if (fresh && section) {
        // Çubuklar sıfırdan dolsun.
        const bars = fresh.querySelectorAll('.r6-anket-sonuc li');
        const widths = Array.from(bars, bar => bar.style.getPropertyValue('--r6-oran'));
        if (!reduceMotion()) bars.forEach(bar => bar.style.setProperty('--r6-oran', '0%'));
        section.replaceWith(fresh);
        requestAnimationFrame(() => requestAnimationFrame(() => bars.forEach((bar, index) => bar.style.setProperty('--r6-oran', widths[index]))));
      }
      window.ografiToast?.success?.('Oyun kaydedildi.');
    } catch (error) {
      buttons.forEach(button => { button.disabled = false; });
      const message = error?.message || 'Oy kaydedilemedi.';
      if (window.ografiToast?.error) window.ografiToast.error(message); else window.alert(message);
    }
  });

  // ---- Favoriler: yazıyı klasöre taşı (seçim değişince kaydedilir) ----
  document.addEventListener('change', async event => {
    const select = event.target.closest?.('[data-r6-klasor-tasi] select');
    if (!select) return;
    const form = select.form;
    const previous = select.dataset.r6Onceki ?? Array.from(select.options).find(option => option.defaultSelected)?.value ?? '';
    // Kilitli (disabled) alan FormData'ya girmez: gövde kilitlemeden önce hazırlanır.
    const body = new FormData(form);
    select.disabled = true;
    try {
      const response = await fetch(form.action, {
        method: 'POST', body, credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
      });
      const data = await response.json().catch(() => null);
      if (!response.ok) throw new Error(data?.message || 'Klasör değiştirilemedi.');
      select.dataset.r6Onceki = select.value;
      window.ografiToast?.success?.(data?.message || 'Kaydedildi.');
      const active = form.dataset.r6AktifKlasor;
      if (active && select.value !== active) {
        const card = form.closest('[data-r6-favori]');
        if (card) {
          card.classList.add('cikiyor');
          setTimeout(() => card.remove(), reduceMotion() ? 0 : 260);
        }
      }
    } catch (error) {
      select.value = previous;
      window.ografiToast?.error?.(error?.message || 'Klasör değiştirilemedi.');
    } finally {
      select.disabled = false;
    }
  });

  // ---- Okundu: yazının ~%70'i kaydırıldı ve okuma süresinin bir kısmı geçti (en az 10 sn) ----
  const initReadBeacon = () => {
    const article = document.querySelector('article.makale[data-r6-okundu]');
    if (!article) return;
    const minutes = Math.max(1, Number(article.dataset.r6OkumaDk) || 1);
    const minMs = Math.min(90000, Math.max(10000, minutes * 60000 * 0.3));
    const started = Date.now();
    let sent = false;
    let frame = 0;
    const check = () => {
      frame = 0;
      if (sent || document.visibilityState === 'hidden') return;
      const rect = article.getBoundingClientRect();
      const seen = Math.min(1, Math.max(0, (window.innerHeight - rect.top) / Math.max(1, rect.height)));
      if (seen < 0.7 || Date.now() - started < minMs) return;
      sent = true;
      window.removeEventListener('scroll', schedule);
      clearInterval(timer);
      const body = new FormData();
      body.set('_token', csrf());
      fetch(article.dataset.r6Okundu, { method: 'POST', body, credentials: 'same-origin', keepalive: true, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(() => {});
    };
    const schedule = () => { if (!frame) frame = requestAnimationFrame(check); };
    window.addEventListener('scroll', schedule, { passive: true });
    const timer = setInterval(check, 5000);
    check();
  };

  // ---- Aşağı çekip yenile (dokunmatik ekranlar) ----
  // Sayfanın en üstündeyken aşağı çekilince başlığın altından bir gösterge iner; eşik aşılıp
  // bırakılınca sayfa yenilenir. Tarayıcının kendi yenilemesi bu sayfalarda kapatılır
  // (overscroll-behavior). iOS Safari sekmesinde Safari'nin kendi yenilemesi kullanılır.
  const initPullToRefresh = () => {
    const coarse = window.matchMedia?.('(pointer: coarse)').matches && 'ontouchstart' in window;
    if (!coarse || document.querySelector('[data-r6-yenile-yok]')) return;
    const standalone = window.matchMedia?.('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const iosBrowser = /iP(hone|ad|od)/.test(navigator.platform || navigator.userAgent) && !standalone;
    if (iosBrowser) return;
    document.documentElement.classList.add('r6-yenile-acik');

    const THRESHOLD = 72;
    const MAX = 118;
    const indicator = document.createElement('div');
    indicator.className = 'r6-yenile';
    indicator.setAttribute('aria-hidden', 'true');
    indicator.innerHTML = '<svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>';
    document.body.append(indicator);

    let startY = 0;
    let startX = 0;
    let pull = 0;
    let tracking = false;
    let active = false;
    let armed = false;
    let busy = false;

    const blocked = target => {
      if (busy || document.querySelector('dialog[open], .modal.show, [aria-modal="true"]:not([hidden])')) return true;
      if (target.closest?.('input, textarea, select, [contenteditable="true"], .codex-editor, #createPostBox, [data-r6-yenile-yok], .fancybox__container, .sohbet-k')) return true;
      // İçeriği kaydırılmış bir iç alanda (liste, panel) çekme o alanı kaydırır.
      for (let node = target; node && node !== document.body; node = node.parentElement) {
        if (node.scrollTop > 0 && node.scrollHeight > node.clientHeight) {
          const overflow = getComputedStyle(node).overflowY;
          if (overflow === 'auto' || overflow === 'scroll') return true;
        }
      }
      return false;
    };
    const render = () => {
      const progress = Math.min(1, pull / THRESHOLD);
      indicator.style.opacity = String(Math.min(1, progress * 1.4));
      indicator.style.transform = `translate3d(0,${Math.round(pull - 52)}px,0) scale(${0.7 + progress * 0.3})`;
      indicator.style.setProperty('--r6-yenile-aci', `${Math.round(pull * 2.6)}deg`);
    };
    const reset = () => {
      indicator.classList.add('birakti');
      indicator.classList.remove('hazir');
      indicator.style.opacity = '0';
      indicator.style.transform = 'translate3d(0,-52px,0) scale(.7)';
      pull = 0;
      armed = false;
    };

    window.addEventListener('touchstart', event => {
      if (event.touches.length !== 1 || window.scrollY > 0 || blocked(event.target)) { tracking = false; return; }
      tracking = true;
      active = false;
      startY = event.touches[0].clientY;
      startX = event.touches[0].clientX;
    }, { passive: true });

    window.addEventListener('touchmove', event => {
      if (!tracking) return;
      const dy = event.touches[0].clientY - startY;
      const dx = event.touches[0].clientX - startX;
      if (!active) {
        // Yatay kaydırma (galeri, sekmeler) ya da yukarı hareket: devralma.
        if (dy < 8 || Math.abs(dx) > Math.abs(dy) || window.scrollY > 0) { if (Math.abs(dx) > 10 || dy < -4) tracking = false; return; }
        active = true;
        const header = document.querySelector('.ust');
        indicator.style.setProperty('--r6-yenile-ust', `${Math.max(0, Math.round(header?.getBoundingClientRect().bottom ?? 0))}px`);
        indicator.classList.remove('birakti', 'yukleniyor');
      }
      if (event.cancelable) event.preventDefault();
      // Lastik etkisi: çektikçe direnç artar.
      pull = Math.min(MAX, (dy - 8) * 0.55);
      const nowArmed = pull >= THRESHOLD;
      if (nowArmed !== armed) {
        armed = nowArmed;
        indicator.classList.toggle('hazir', armed);
        if (armed) navigator.vibrate?.(8);
      }
      render();
    }, { passive: false });

    const finish = () => {
      if (!tracking) return;
      tracking = false;
      if (!active) return;
      active = false;
      if (!armed) { reset(); return; }
      busy = true;
      indicator.classList.add('birakti', 'yukleniyor');
      indicator.classList.remove('hazir');
      indicator.style.setProperty('--r6-yenile-aci', '0deg');
      indicator.style.opacity = '1';
      indicator.style.transform = 'translate3d(0,16px,0) scale(1)';
      setTimeout(() => window.location.reload(), reduceMotion() ? 0 : 260);
    };
    window.addEventListener('touchend', finish, { passive: true });
    window.addEventListener('touchcancel', () => { if (tracking && active && !busy) reset(); tracking = false; active = false; }, { passive: true });
    // Geri/ileri önbelleğinden dönülünce gösterge takılı kalmasın.
    window.addEventListener('pageshow', () => { busy = false; indicator.classList.remove('yukleniyor'); reset(); });
  };

  const ready = fn => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn, { once: true }) : fn());
  ready(() => {
    initProgress();
    initReadBeacon();
    initPullToRefresh();
    initComposer(document);
  });

  window.OgrafiOzellikler = { csrf, reduceMotion, ready };
})();
