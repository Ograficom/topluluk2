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
    const dateBox = group.querySelector('[data-r6-yayin-tarih]');
    const dateInput = dateBox?.querySelector('input');
    if (dateBox) dateBox.hidden = mode !== 'schedule';
    if (dateInput) {
      dateInput.disabled = mode !== 'schedule';
      dateInput.required = mode === 'schedule';
    }
    const draftNote = group.querySelector('[data-r6-taslak-not]');
    if (draftNote) draftNote.hidden = mode !== 'draft';
    const button = form?.querySelector('.repost-publish-btn');
    if (button && !form.hasAttribute('aria-busy')) {
      const label = { now: group.dataset.r6DugmeYayinla, schedule: group.dataset.r6DugmeZamanla, draft: group.dataset.r6DugmeTaslak }[mode];
      if (label) button.textContent = label;
    }
  };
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
        panel.querySelector('[data-r6-anket-satir] input, .r6-anket-girdi')?.focus({ preventScroll: true });
        // Anket ve altındaki araç çubuğu/Yayınla birlikte görünsün; telefonda alt menünün üstünde kalsın.
        requestAnimationFrame(() => {
          const footer = panel.closest('form')?.querySelector('.repost-modal-footer') || panel;
          const nav = document.querySelector('.alt-menu');
          const limit = (nav && getComputedStyle(nav).display !== 'none' ? nav.getBoundingClientRect().top : innerHeight) - 8;
          const overflow = footer.getBoundingClientRect().bottom - limit;
          const room = panel.getBoundingClientRect().top - 64;
          if (overflow > 0) scrollBy({ top: Math.min(overflow, Math.max(0, room)), behavior: reduceMotion() ? 'auto' : 'smooth' });
        });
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

  // Onay isteyen formlar (<form data-r6-onay="…"> / data-confirm) app.js'teki Ografi onay penceresiyle açılır.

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

  // ---- Favoriler: yazıyı klasöre taşı (menüden seçince kaydedilir) ----
  document.addEventListener('submit', async event => {
    const form = event.target.closest?.('[data-r6-klasor-tasi]');
    const choice = event.submitter;
    if (!form || choice?.name !== 'folder') return;
    event.preventDefault();
    const opener = form.querySelector('[data-r6-ac]');
    const label = form.querySelector('[data-r6-klasor-adi]');
    const items = [...form.querySelectorAll('[name="folder"]')];
    const current = items.find(item => item.getAttribute('aria-checked') === 'true');
    const mark = item => {
      items.forEach(other => other.setAttribute('aria-checked', String(other === item)));
      label.textContent = item?.querySelector('span').textContent || 'Klasörsüz';
    };
    if (opener.getAttribute('aria-expanded') === 'true') opener.click();
    if (choice === current || opener.disabled) return;
    const body = new FormData(form);
    body.set('folder', choice.value);
    opener.disabled = true;
    mark(choice);
    try {
      const response = await fetch(form.action, {
        method: 'POST', body, credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
      });
      const data = await response.json().catch(() => null);
      if (!response.ok) throw new Error(data?.message || 'Klasör değiştirilemedi.');
      window.ografiToast?.success?.(data?.message || 'Kaydedildi.');
      const active = form.dataset.r6AktifKlasor;
      if (active && choice.value !== active) {
        const card = form.closest('[data-r6-favori]');
        if (card) {
          card.classList.add('cikiyor');
          setTimeout(() => card.remove(), reduceMotion() ? 0 : 260);
        }
      }
    } catch (error) {
      mark(current);
      window.ografiToast?.error?.(error?.message || 'Klasör değiştirilemedi.');
    } finally {
      opener.disabled = false;
    }
  });

  // ---- Yer imi simgesi: üyenin klasörü varsa menü açılır. Kayıtlı değilse hemen kaydedilir, menüden klasörü seçilir. ----
  let folderBox = null;
  let folderOpener = null;
  let lastPress = null;
  const icons = {
    bookmark: '<path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4.5L5 21V4a1 1 0 0 1 1-1z"/>',
    folder: '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
    check: '<path d="M20 6 9 17l-5-5"/>',
  };
  const icon = (name, extra = '') => `<svg class="${extra}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${icons[name]}</svg>`;
  const closeFolders = focus => {
    if (!folderBox) return false;
    folderBox.remove();
    folderBox = null;
    if (focus) folderOpener?.focus({ preventScroll: true });
    return true;
  };
  const folderRow = (name, text, checked) => {
    const row = document.createElement('button');
    row.type = 'button';
    row.innerHTML = `${icon(name)}<span></span>${checked ? icon('check', 'sec-i') : ''}`;
    row.querySelector('span').textContent = text;
    if (checked !== undefined) { row.setAttribute('role', 'menuitemradio'); row.setAttribute('aria-checked', String(checked)); } else row.setAttribute('role', 'menuitem');
    return row;
  };
  const placeFolders = () => {
    const at = folderOpener.getBoundingClientRect();
    const box = folderBox.getBoundingClientRect();
    const width = document.documentElement.clientWidth;
    const above = at.top - box.height - 8;
    const below = at.bottom + 8;
    folderBox.style.left = `${Math.max(8, Math.min(at.left, width - box.width - 8))}px`;
    folderBox.style.top = `${below + box.height <= innerHeight - 80 || above < 64 ? Math.max(8, Math.min(below, innerHeight - box.height - 8)) : above}px`;
  };
  const folderRequest = async (url, body) => {
    const response = await fetch(url, {
      method: body ? 'POST' : 'GET', body, credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
    });
    const data = await response.json().catch(() => null);
    if (!response.ok) throw new Error(data?.message || 'İşlem tamamlanamadı.');
    return data;
  };
  const idle = async form => { for (let i = 0; form.dataset.r6Mesgul && i < 100; i++) await new Promise(done => setTimeout(done, 100)); };
  const chooseFolder = async (form, folder) => {
    closeFolders(true);
    try {
      await idle(form); // kaydetme isteği bitmeden taşınırsa kayıt geri alınabilir
      const body = new FormData();
      body.set('folder', folder?.id ?? '');
      const data = await folderRequest(form.dataset.r6Tasi, body);
      window.ografiToast?.success?.(data?.message || 'Kaydedildi.');
      // Favorilerim sayfasındaki kart: klasör adı ve menüsü de değişsin
      const move = form.closest('[data-r6-favori]')?.querySelector('[data-r6-klasor-tasi]');
      if (move) {
        move.querySelector('[data-r6-klasor-adi]').textContent = folder?.name || 'Klasörsüz';
        move.querySelectorAll('[name="folder"]').forEach(item => item.setAttribute('aria-checked', String(item.value === String(folder?.id ?? ''))));
      }
    } catch (error) {
      window.ografiToast?.error?.(error.message);
    }
  };
  const openFolders = async (form, saved) => {
    let data;
    try { data = await folderRequest(form.dataset.r6Klasorler); } catch (error) { window.ografiToast?.error?.(error.message); return; }
    closeFolders();
    const box = document.createElement('div');
    box.className = 'menu-k r6-klasor-kutu';
    box.setAttribute('role', 'menu');
    box.setAttribute('aria-label', 'Klasör seç');
    const none = folderRow('bookmark', 'Klasörsüz', data.current === null);
    none.addEventListener('click', () => (data.current === null ? closeFolders(true) : chooseFolder(form, null)));
    box.append(none);
    data.folders.forEach(folder => {
      const row = folderRow('folder', folder.name, folder.id === data.current);
      row.addEventListener('click', () => (folder.id === data.current ? closeFolders(true) : chooseFolder(form, folder)));
      box.append(row);
    });
    const foot = document.createElement('div');
    foot.className = 'r6-klasor-alt';
    if (data.can_create) {
      const add = folderRow('plus', 'Yeni klasör');
      add.addEventListener('click', () => {
        const create = document.createElement('form');
        create.className = 'r6-klasor-ekle';
        create.innerHTML = '<input type="text" name="name" maxlength="60" required placeholder="Klasör adı" aria-label="Klasör adı" autocomplete="off"><button type="submit" class="mavi">Ekle</button>';
        create.addEventListener('submit', async event => {
          event.preventDefault();
          event.stopPropagation();
          const button = create.querySelector('button');
          button.disabled = true;
          try { await chooseFolder(form, (await folderRequest('/favorites/folders', new FormData(create))).folder); }
          catch (error) { button.disabled = false; window.ografiToast?.error?.(error.message); }
        });
        add.replaceWith(create);
        create.elements.name.focus();
        placeFolders();
      });
      foot.append(add);
    }
    if (saved) {
      const remove = folderRow('trash', 'Favorilerden çıkar');
      remove.classList.add('kirmizi');
      remove.addEventListener('click', async () => { closeFolders(true); await idle(form); form.dataset.r6Cikar = '1'; form.requestSubmit(); });
      foot.append(remove);
    }
    if (foot.children.length) box.append(foot);
    folderBox = box;
    (form.closest('[data-reels]') || document.body).append(box);
    placeFolders();
    box.querySelector('[aria-checked="true"]')?.focus({ preventScroll: true });
  };
  document.addEventListener('click', event => {
    lastPress = { target: event.target.closest?.('button,a'), at: event.timeStamp };
    if (folderBox && !folderBox.contains(event.target)) closeFolders();
  }, true);
  document.addEventListener('submit', event => {
    const form = event.target;
    if (!form.matches?.('form[data-r6-klasorler]')) return;
    if (form.dataset.r6Cikar) { delete form.dataset.r6Cikar; return; }
    const saved = form.dataset.r6Durum === '1';
    if (saved) { event.preventDefault(); event.stopImmediatePropagation(); }
    if (form.dataset.r6Mesgul) return;
    folderOpener = lastPress?.target?.isConnected && event.timeStamp - lastPress.at < 1000 ? lastPress.target : form.querySelector('button');
    openFolders(form, true); // ilk kez kaydederken de menüden geri alınabilir
  }, true);
  document.addEventListener('keydown', event => {
    if (!folderBox) return;
    if (event.key === 'Escape') { event.preventDefault(); event.stopImmediatePropagation(); closeFolders(true); return; }
    if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
    const rows = [...folderBox.querySelectorAll('button,input')];
    event.preventDefault();
    event.stopImmediatePropagation();
    rows[(rows.indexOf(document.activeElement) + (event.key === 'ArrowDown' ? 1 : -1) + rows.length) % rows.length].focus();
  }, true);
  document.addEventListener('scroll', event => { if (folderBox && !folderBox.contains(event.target) && !folderBox.querySelector('input')) closeFolders(); }, true);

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
    // Sohbet kartı telefonda sabit katmanda (z-index 50); gösterge onun üstünde kalmalı.
    if (document.querySelector('.sohbet-k')) indicator.style.zIndex = '60';

    let startY = 0;
    let startX = 0;
    let pull = 0;
    let tracking = false;
    let active = false;
    let armed = false;
    let busy = false;

    const blocked = target => {
      if (busy) return true;
      // Gizli duran paneller (ör. arama paneli #r6Ara: aria-hidden="true", hidden niteliği yok) açık pencere sayılmaz;
      // yalnız ekranda gerçekten görünen pencere çekip yenilemeyi durdurur.
      const openDialog = [...document.querySelectorAll('dialog[open], .modal.show, [aria-modal="true"]:not([hidden]):not([aria-hidden="true"])')]
        .some(el => el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden');
      if (openDialog) return true;
      if (target.closest?.('input, textarea, select, [contenteditable="true"], .codex-editor, #createPostBox, [data-r6-yenile-yok], .fancybox__container, .yazici-f, .sohbet-yan')) return true;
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
      if (event.touches.length !== 1 || window.scrollY > 1 || blocked(event.target)) { tracking = false; return; }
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
        if (dy < 8 || Math.abs(dx) > Math.abs(dy) || window.scrollY > 1) { if (Math.abs(dx) > 10 || dy < -4) tracking = false; return; }
        active = true;
        // Sohbet sayfasında site başlığı gizli: gösterge sohbetin kendi üst çubuğunun altından iner.
        const header = document.querySelector('.sohbet-k .s-ust') || document.querySelector('.ust');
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

  /* Bildirim yığınları: dokununca açılır, "Daha az göster" ile toplanır. Panel canlı yenilenince açık yığın açık kalır. */
  const initNotificationGroups = () => {
    const opened = new Set();
    const scopeOf = group => (group.closest('#notificationMenu') ? 'panel:' : 'sayfa:') + group.dataset.bildGrup;
    const setOpen = (group, open, instant = false) => {
      group.classList.toggle('acik', open);
      group.classList.remove('tam');
      group.querySelector('[data-bild-ac]')?.setAttribute('aria-expanded', String(open));
      opened[open ? 'add' : 'delete'](scopeOf(group));
      // Açılma bitince satır menüleri (⋯) yığının dışına taşabilsin.
      clearTimeout(group.r6BildTimer);
      if (open) group.r6BildTimer = setTimeout(() => group.classList.add('tam'), instant || reduceMotion() ? 0 : 340);
    };
    document.addEventListener('click', event => {
      const button = event.target.closest?.('[data-bild-ac],[data-bild-kapat]');
      const group = button?.closest('[data-bild-grup]');
      if (!group) return;
      const open = button.hasAttribute('data-bild-ac');
      if (!open) group.querySelectorAll('details[open]').forEach(item => { item.open = false; });
      setOpen(group, open);
      // Fareyle tıklamada odak bırakılır; panel, içinde odak varken kendini yenilemiyor.
      if (event.detail) button.blur();
      else group.querySelector(open ? '[data-bild-kapat]' : '[data-bild-ac]')?.focus({ preventScroll: true });
      if (!open && group.getBoundingClientRect().top < 0) group.scrollIntoView({ block: 'start', behavior: reduceMotion() ? 'auto' : 'smooth' });
    });
    const list = document.querySelector('#notificationMenu .notification-menu__list');
    if (list) new MutationObserver(() => list.querySelectorAll('[data-bild-grup]:not(.acik)').forEach(group => {
      if (opened.has(scopeOf(group))) setOpen(group, true, true);
    })).observe(list, { childList: true });
  };

  const ready = fn => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn, { once: true }) : fn());
  ready(() => {
    initProgress();
    initReadBeacon();
    initPullToRefresh();
    initNotificationGroups();
    initComposer(document);
  });

  window.OgrafiOzellikler = { csrf, reduceMotion, ready };
})();
