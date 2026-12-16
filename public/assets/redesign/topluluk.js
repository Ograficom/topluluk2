/* Topluluk özellikleri (2026-12-13; bkz. topluluk.css). Her bölüm yalnız kendi işaretli öğesi sayfada varsa çalışır:
   kaldığın yerden devam, seçip alıntıla/paylaş, yorum alıntılama ve öne çıkarma, etkinlik sayacı, çevrimdışı kaydet,
   editörde etkinlik alanı ve iç bağlantı önerisi, düzenleme geçmişinde sürüm farkı. */
(() => {
  'use strict';

  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  const toast = (type, message) => {
    const t = window.ografiToast;
    if (t && typeof t[type] === 'function') t[type](message);
  };
  const store = {
    get(key, fallback) { try { const v = localStorage.getItem(key); return v === null ? fallback : JSON.parse(v); } catch (_) { return fallback; } },
    set(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch (_) { /* depolama kapalı */ } },
    remove(key) { try { localStorage.removeItem(key); } catch (_) { /* depolama kapalı */ } },
  };
  const el = (tag, attrs = {}, text) => {
    const node = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => { if (v !== null && v !== undefined) node.setAttribute(k, v); });
    if (text !== undefined) node.textContent = text;
    return node;
  };
  const article = () => document.querySelector('article.makale[data-post-id]');
  const canonicalUrl = () => {
    const link = document.querySelector('link[rel="canonical"]')?.href;
    return link || location.origin + location.pathname;
  };

  /* ---------- 1. Kaldığın yerden devam ---------- */
  const initResume = () => {
    const post = article();
    if (!post) return;
    const key = 'r6-konum-' + post.dataset.postId;
    const ratio = () => {
      const rect = post.getBoundingClientRect();
      const total = rect.height - innerHeight;
      return total <= 0 ? 1 : Math.min(1, Math.max(0, -rect.top / total));
    };
    let timer = 0;
    addEventListener('scroll', () => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        const r = ratio();
        if (r >= 0.95) store.remove(key);
        else if (r >= 0.08) store.set(key, { r: Math.round(r * 1000) / 1000, t: Date.now() });
      }, 400);
    }, { passive: true });

    const saved = store.get(key, null);
    if (!saved || typeof saved.r !== 'number' || saved.r < 0.08 || saved.r >= 0.95) return;
    if (Date.now() - (saved.t || 0) > 30 * 864e5) { store.remove(key); return; }
    if (location.hash || scrollY > 200) return;
    const pill = el('button', { type: 'button', class: 'r6-devam' });
    pill.append(el('span', { class: 'r6-devam-yuzde', 'aria-hidden': 'true' }, '%' + Math.round(saved.r * 100)));
    pill.append(el('span', {}, 'Kaldığın yere git'));
    const close = el('span', { class: 'r6-devam-kapat', role: 'button', tabindex: '0', 'aria-label': 'Kapat' }, '×');
    pill.append(close);
    // Masaüstünde yazının yüzen hapının (beğen, yorum, paylaş) üstünde; telefonda üst çubuğun altında.
    const floating = document.querySelector('.yuzen');
    if (floating && matchMedia('(min-width: 701px)').matches) {
      pill.classList.add('yuzende');
      floating.append(pill);
    } else {
      document.body.append(pill);
    }
    requestAnimationFrame(() => pill.classList.add('acik'));
    const hide = () => { pill.classList.remove('acik'); setTimeout(() => pill.remove(), 300); };
    const autoHide = setTimeout(hide, 9000);
    pill.addEventListener('click', event => {
      clearTimeout(autoHide);
      if (event.target === close) { store.remove(key); hide(); return; }
      const rect = post.getBoundingClientRect();
      const top = scrollY + rect.top + saved.r * (rect.height - innerHeight);
      scrollTo({ top: Math.max(0, top), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
      hide();
    });
    close.addEventListener('keydown', event => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); close.click(); } });
  };

  /* ---------- 2. Metin seçip alıntıla / paylaş ---------- */
  const fillComment = (text, mention, parentId) => {
    const box = document.getElementById('comment-body');
    if (!box) return false;
    const quote = '“' + text.trim().replace(/\s+/g, ' ').slice(0, 300) + '”';
    const prefix = mention ? mention + ' ' : '';
    box.value = (box.value.trim() ? box.value.trim() + '\n' : '') + prefix + quote + '\n';
    const form = box.closest('form');
    const parent = form?.querySelector('input[name="parent_id"]');
    if (parent && parentId) {
      parent.value = parentId;
      let note = form.querySelector('[data-r6-alinti-not]');
      if (!note) {
        note = el('p', { class: 'yanit-bilgi', 'data-r6-alinti-not': '' });
        form.querySelector('.yorum-alan')?.before(note);
      }
      note.textContent = 'Alıntılayarak yanıt yazıyorsun. ';
      const cancel = el('button', { type: 'button', class: 'r6-alinti-vazgec' }, 'Vazgeç');
      cancel.addEventListener('click', () => { parent.value = ''; note.remove(); });
      note.append(cancel);
    }
    box.dispatchEvent(new Event('input', { bubbles: true }));
    box.scrollIntoView({ block: 'center', behavior: 'smooth' });
    box.focus({ preventScroll: true });
    box.setSelectionRange(box.value.length, box.value.length);
    return true;
  };

  const initSelection = () => {
    const post = article();
    const body = post?.querySelector('.metin');
    if (!body) return;
    const bubble = el('div', { class: 'r6-secim', role: 'toolbar', 'aria-label': 'Seçili metin', hidden: '' });
    const quoteBtn = el('button', { type: 'button' });
    quoteBtn.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M7 7h4v4H8c0 2 1 3 3 3v2c-3 0-5-2-5-5V8a1 1 0 0 1 1-1Zm8 0h4v4h-3c0 2 1 3 3 3v2c-3 0-5-2-5-5V8a1 1 0 0 1 1-1Z"/></svg><span>Alıntıla</span>';
    const shareBtn = el('button', { type: 'button' });
    shareBtn.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg><span>Paylaş</span>';
    // Telefonun kendi seçim çubuğundaki işlemler de burada: kopyala, tümünü seç, web'de ara (simge düğmeler).
    const iconBtn = (label, path) => {
      const button = el('button', { type: 'button', 'aria-label': label, title: label });
      button.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + path + '</svg>';
      return button;
    };
    const copyBtn = iconBtn('Kopyala', '<rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>');
    const allBtn = iconBtn('Tümünü seç', '<path d="M5 3a2 2 0 0 0-2 2M19 3a2 2 0 0 1 2 2M21 19a2 2 0 0 1-2 2M5 21a2 2 0 0 1-2-2M9 3h1M9 21h1M14 3h1M14 21h1M3 9v1M21 9v1M3 14v1M21 14v1"/>');
    const searchBtn = iconBtn('Web’de ara', '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>');
    bubble.append(copyBtn, allBtn, searchBtn);
    if (document.getElementById('comment-body')) bubble.append(quoteBtn);
    bubble.append(shareBtn);
    document.body.append(bubble);
    let current = '';
    const coarse = matchMedia('(pointer: coarse)');
    // Dokunmatik ekranda tarayıcının kendi seçimi kapatılır (telefonun "Kopyala · Web arama" çubuğu ve Chrome'un alttaki
    // "Dokunarak Ara" önerisi açılmasın); yerine Ografi'nin seçimi çalışır: basılı tut = kelime seçilir, parmağı kaydır =
    // seçim uzar. Seçim CSS Custom Highlight API ile boyanır; desteklemeyen tarayıcıda yerel seçim olduğu gibi kalır.
    const custom = coarse.matches && typeof Highlight === 'function' && !!globalThis.CSS?.highlights
        && typeof document.caretRangeFromPoint === 'function';
    let customRange = null;
    const paint = () => {
      if (!custom) return;
      if (customRange) CSS.highlights.set('r6-secim', new Highlight(customRange));
      else CSS.highlights.delete('r6-secim');
    };
    // Telefondaki gibi iki mavi seçim tutamacı (yalnız Ografi seçiminde): başta sağ üst köşesi, sonda sol üst köşesi sivri damla.
    const makeHandle = start => {
      const handle = el('span', { class: 'r6-secim-tutamac', 'aria-hidden': 'true' });
      handle.style.cssText = 'position:fixed;z-index:69;width:22px;height:22px;display:none;touch-action:none;'
        + 'background:var(--accent,#0B5DD7);border-radius:' + (start ? '50% 0 50% 50%' : '0 50% 50% 50%')
        + ';box-shadow:0 1px 3px rgba(0,0,0,.25)';
      document.body.append(handle);
      return handle;
    };
    const handles = custom ? [makeHandle(true), makeHandle(false)] : [];
    // Tutamaç konumu: seçimin ilk satır kutusunun sol altı ve son satır kutusunun sağ altı.
    const caretRect = (range, atStart) => {
      const rects = [...range.getClientRects()].filter(r => r.width > 0 && r.height > 0);
      const edge = atStart ? rects[0] : rects[rects.length - 1];
      if (!edge) { const r = range.getBoundingClientRect(); return { left: atStart ? r.left : r.right, bottom: r.bottom }; }
      return { left: atStart ? edge.left : edge.right, bottom: edge.bottom };
    };
    const placeHandles = range => {
      if (!custom) return;
      if (!range) { handles.forEach(h => { h.style.display = 'none'; }); return; }
      const a = caretRect(range, true), b = caretRect(range, false);
      handles[0].style.display = handles[1].style.display = 'block';
      handles[0].style.left = (a.left - 22) + 'px';
      handles[0].style.top = a.bottom + 'px';
      handles[1].style.left = b.left + 'px';
      handles[1].style.top = b.bottom + 'px';
    };
    const activeRange = () => {
      if (custom) return customRange && !customRange.collapsed ? customRange : null;
      const sel = getSelection();
      if (!sel || sel.isCollapsed || !sel.rangeCount) return null;
      return sel.getRangeAt(0);
    };
    const clearSelection = () => {
      if (custom) { customRange = null; paint(); } else getSelection()?.removeAllRanges();
    };
    let dragging = false;
    const hide = () => { bubble.hidden = true; current = ''; if (!customRange) placeHandles(null); };
    const update = () => {
      const range = activeRange();
      if (!range) { hide(); placeHandles(null); return; }
      placeHandles(range);
      if (!body.contains(range.commonAncestorContainer)) { hide(); return; }
      const text = range.toString().trim();
      if (text.length < 2) { hide(); return; }
      // Alıntı ve paylaşım kısa seçimler içindir; uzun seçimde (ör. Tümünü seç) yalnız kopyala/ara kalır.
      const short = text.length >= 8 && text.length <= 600;
      // .r6-secim button "display" verdiği için hidden yerine satır içi display kullanılır.
      quoteBtn.style.display = short ? '' : 'none';
      shareBtn.style.display = short ? '' : 'none';
      allBtn.style.display = body.textContent.trim().length <= text.length + 2 ? 'none' : '';
      const rect = range.getBoundingClientRect();
      if (!rect.width && !rect.height) { hide(); return; }
      current = text;
      if (dragging) { bubble.hidden = true; return; } // tutamaç sürüklenirken kutu gizli, bırakınca açılır
      bubble.hidden = false;
      const width = bubble.offsetWidth;
      const left = Math.max(8, Math.min(innerWidth - width - 8, rect.left + rect.width / 2 - width / 2));
      const height = bubble.offsetHeight;
      let top;
      if (coarse.matches && !custom) {
        // Yerel seçimde telefonun çubuğu seçimin üstünde açılır; kutu seçimin altına konur.
        const below = rect.bottom + 36;
        top = below + height < innerHeight - 96 ? below : Math.max(8, rect.top - height - 72);
      } else {
        const above = rect.top - height - 10;
        top = above > 8 ? above : (rect.bottom + 10 + height < innerHeight - 96 ? rect.bottom + 10 : Math.max(8, innerHeight - 96 - height));
      }
      bubble.style.left = left + 'px';
      bubble.style.top = top + 'px';
    };
    let frame = 0;
    if (custom) {
      document.head.append(el('style', {}, '::highlight(r6-secim){background-color:color-mix(in srgb,var(--accent,#0B5DD7) 30%,transparent);color:inherit}'));
      body.style.userSelect = 'none';
      body.style.webkitUserSelect = 'none';
      body.style.webkitTouchCallout = 'none';
      // Kelime sınırları: harf/rakam dışı karakterde biter.
      const isWord = ch => /[\p{L}\p{N}’'-]/u.test(ch);
      const caretAt = (x, y) => {
        const r = document.caretRangeFromPoint(x, y);
        return r && body.contains(r.startContainer) && r.startContainer.nodeType === 3 ? r : null;
      };
      const wordRange = caret => {
        const node = caret.startContainer, text = node.textContent;
        let a = caret.startOffset, b = caret.startOffset;
        // Sayı içindeki nokta ve virgül (12.000, 3,5) kelimeyi bölmez.
        const joins = i => /[.,]/.test(text[i] || '') && /\d/.test(text[i - 1] || '') && /\d/.test(text[i + 1] || '');
        while (a > 0 && (isWord(text[a - 1]) || joins(a - 1))) a--;
        while (b < text.length && (isWord(text[b]) || joins(b))) b++;
        if (a === b) return null;
        const r = document.createRange();
        r.setStart(node, a); r.setEnd(node, b);
        return r;
      };
      let press = null, timer = 0, anchor = null, selecting = false, lastSelectEnd = 0;
      const extendTo = (x, y) => {
        const caret = caretAt(x, y);
        if (!caret || !anchor) return;
        const focus = wordRange(caret) || caret;
        const r = document.createRange();
        if (anchor.compareBoundaryPoints(Range.START_TO_START, focus) <= 0) {
          r.setStart(anchor.startContainer, anchor.startOffset); r.setEnd(focus.endContainer, focus.endOffset);
        } else {
          r.setStart(focus.startContainer, focus.startOffset); r.setEnd(anchor.endContainer, anchor.endOffset);
        }
        customRange = r; paint(); update();
      };
      body.addEventListener('contextmenu', event => event.preventDefault());
      body.addEventListener('touchstart', event => {
        if (event.touches.length !== 1) { clearTimeout(timer); return; }
        const t = event.touches[0];
        press = { x: t.clientX, y: t.clientY };
        clearTimeout(timer);
        timer = setTimeout(() => {
          const caret = caretAt(press.x, press.y);
          const word = caret && wordRange(caret);
          if (!word) return;
          anchor = word; selecting = true;
          customRange = word.cloneRange(); paint(); update();
          navigator.vibrate?.(8);
        }, 420);
      }, { passive: true });
      body.addEventListener('touchmove', event => {
        const t = event.touches[0];
        if (!selecting) {
          if (press && Math.hypot(t.clientX - press.x, t.clientY - press.y) > 10) clearTimeout(timer);
          return;
        }
        event.preventDefault(); // seçim sürerken sayfa kaymasın
        extendTo(t.clientX, t.clientY);
      }, { passive: false });
      const endPress = () => { clearTimeout(timer); if (selecting) lastSelectEnd = Date.now(); press = null; selecting = false; };
      body.addEventListener('touchend', endPress);
      body.addEventListener('touchcancel', endPress);
      // Tutamaç sürükleme: parmağın biraz üstündeki satıra göre seçimin o ucu taşınır; uçlar yer değiştirebilir.
      handles.forEach((handle, index) => {
        let fixedEnd = null;
        handle.addEventListener('touchstart', event => {
          if (!customRange) return;
          event.preventDefault();
          dragging = true;
          handles.forEach(h => { h.style.pointerEvents = 'none'; });
          const other = customRange.cloneRange();
          other.collapse(index !== 0); // sabit kalan uç: başı sürüklerken son, sonu sürüklerken baş
          fixedEnd = other;
          bubble.hidden = true;
        }, { passive: false });
        handle.addEventListener('touchmove', event => {
          if (!dragging || !fixedEnd) return;
          event.preventDefault();
          const t = event.touches[0];
          const caret = caretAt(t.clientX, t.clientY - 30);
          if (!caret) return;
          const r = document.createRange();
          if (fixedEnd.compareBoundaryPoints(Range.START_TO_START, caret) <= 0) {
            r.setStart(fixedEnd.startContainer, fixedEnd.startOffset); r.setEnd(caret.startContainer, caret.startOffset);
          } else {
            r.setStart(caret.startContainer, caret.startOffset); r.setEnd(fixedEnd.startContainer, fixedEnd.startOffset);
          }
          if (r.collapsed) return;
          customRange = r; paint(); update();
        }, { passive: false });
        const stop = () => {
          if (!dragging) return;
          dragging = false; fixedEnd = null;
          handles.forEach(h => { h.style.pointerEvents = ''; });
          lastSelectEnd = Date.now();
          update();
        };
        handle.addEventListener('touchend', stop);
        handle.addEventListener('touchcancel', stop);
      });
      // Seçimin ve kutunun dışına dokununca seçim kalkar.
      document.addEventListener('touchstart', event => {
        if (!customRange || bubble.contains(event.target) || handles.includes(event.target)) return;
        if (body.contains(event.target)) return; // yeni basılı tutma kendi seçimini kurar
        customRange = null; paint(); hide();
      }, { passive: true });
      body.addEventListener('click', () => { if (customRange && !selecting && Date.now() - lastSelectEnd > 600) { customRange = null; paint(); hide(); } });
    } else {
      document.addEventListener('selectionchange', () => { cancelAnimationFrame(frame); frame = requestAnimationFrame(update); });
    }
    addEventListener('scroll', () => { if (!bubble.hidden) update(); }, { passive: true });
    bubble.addEventListener('pointerdown', event => event.preventDefault());
    copyBtn.addEventListener('click', async () => {
      if (!current) return;
      try {
        await navigator.clipboard.writeText(current);
        toast('success', 'Metin kopyalandı.');
      } catch (_) {
        try { document.execCommand('copy'); toast('success', 'Metin kopyalandı.'); } catch (__) { toast('error', 'Kopyalanamadı.'); }
      }
      clearSelection();
      hide();
    });
    allBtn.addEventListener('click', () => {
      const range = document.createRange();
      range.selectNodeContents(body);
      if (custom) { customRange = range; paint(); update(); return; }
      const sel = getSelection();
      sel?.removeAllRanges();
      sel?.addRange(range);
    });
    searchBtn.addEventListener('click', () => {
      if (!current) return;
      const query = current.replace(/\s+/g, ' ').slice(0, 200);
      window.open('https://www.google.com/search?q=' + encodeURIComponent(query), '_blank', 'noopener');
      clearSelection();
      hide();
    });
    quoteBtn.addEventListener('click', () => {
      if (!current) return;
      fillComment(current, '', null);
      clearSelection();
      hide();
    });
    shareBtn.addEventListener('click', async () => {
      if (!current) return;
      const short = current.replace(/\s+/g, ' ').slice(0, 300);
      const fragmentText = short.length > 80 ? short.slice(0, 40).trim() + ',' + short.slice(-30).trim() : short;
      const parts = fragmentText.split(',').map(encodeURIComponent).join(',');
      const url = canonicalUrl() + '#:~:text=' + parts;
      const title = document.querySelector('article.makale h1')?.textContent?.trim() || document.title;
      clearSelection();
      hide();
      if (navigator.share) {
        try { await navigator.share({ title, text: '“' + short + '”', url }); return; } catch (error) { if (error?.name === 'AbortError') return; }
      }
      try {
        await navigator.clipboard.writeText('“' + short + '”\n' + url);
        toast('success', 'Alıntı ve bağlantı kopyalandı.');
      } catch (_) {
        toast('error', 'Kopyalanamadı.');
      }
    });
  };

  /* ---------- 3. Yorum: alıntıla ve yazarın öne çıkarması ---------- */
  const closeMenus = origin => {
    const menu = origin.closest('.menu-k');
    if (menu) {
      menu.hidden = true;
      document.querySelector('[data-r6-ac="' + menu.id + '"]')?.setAttribute('aria-expanded', 'false');
    }
  };
  document.addEventListener('click', async event => {
    const quote = event.target.closest('[data-r6-alinti]');
    if (quote) {
      event.preventDefault();
      closeMenus(quote);
      if (!fillComment(quote.dataset.r6Alinti || '', quote.dataset.r6AlintiAd || '', quote.dataset.r6AlintiYanit || null)) {
        toast('error', 'Bu yazıya yorum yazılamıyor.');
      }
      return;
    }
    const pin = event.target.closest('[data-r6-yorum-sec]');
    if (pin) {
      event.preventDefault();
      closeMenus(pin);
      try {
        const response = await fetch(pin.dataset.r6YorumSec, {
          method: 'POST', credentials: 'same-origin',
          headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || 'İşlem yapılamadı.');
        toast('success', data.message || 'Güncellendi.');
        const target = pin.getAttribute('href') || '#comments';
        location.replace(location.pathname + location.search + target);
        location.reload();
      } catch (error) {
        toast('error', error.message || 'Bağlantı kurulamadı.');
      }
    }
  });

  /* ---------- Okuma süresi: saat simgesine basınca "2 dk okuma" simgenin altında baloncukta görünür ---------- */
  const closeReading = except => {
    document.querySelectorAll('[data-r6-okuma-ac][aria-expanded="true"]').forEach(button => {
      if (button === except) return;
      button.setAttribute('aria-expanded', 'false');
      const label = button.querySelector('span');
      if (label) label.hidden = true;
    });
  };
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-r6-okuma-ac]');
    if (!button) { closeReading(null); return; }
    event.preventDefault();
    event.stopPropagation();
    closeReading(button);
    const label = button.querySelector('span');
    const open = button.getAttribute('aria-expanded') !== 'true';
    button.setAttribute('aria-expanded', String(open));
    if (!label) return;
    label.hidden = !open;
    if (!open) return;
    const rect = button.getBoundingClientRect();
    label.style.left = '0px';
    label.style.top = '0px';
    const width = label.offsetWidth;
    label.style.left = Math.max(8, Math.min(innerWidth - width - 8, rect.left + rect.width / 2 - width / 2)) + 'px';
    label.style.top = (rect.bottom + 6) + 'px';
  });
  addEventListener('scroll', () => closeReading(null), { passive: true });
  addEventListener('resize', () => closeReading(null), { passive: true });

  /* ---------- 4. Etkinlik / canlı tartışma ---------- */
  const initEvent = () => {
    const box = document.querySelector('[data-r6-etkinlik]');
    if (!box) return;
    const start = new Date(box.dataset.baslangic);
    const end = new Date(box.dataset.bitis);
    if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime())) return;
    // Saatler okurun kendi saat diliminde gösterilir.
    try {
      const times = box.querySelectorAll('time');
      const day = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' });
      const hour = new Intl.DateTimeFormat('tr-TR', { hour: '2-digit', minute: '2-digit' });
      if (times[0]) times[0].textContent = day.format(start);
      if (times[1]) times[1].textContent = hour.format(end);
    } catch (_) { /* eski tarayıcı: sunucu metni kalır */ }
    const counter = box.querySelector('[data-r6-etkinlik-sayac]');
    const title = box.querySelector('[data-r6-etkinlik-baslik]');
    const commentsCount = () => Number((document.querySelector('.yorumlar h3 .say-y')?.textContent || '0').replace(/\D/g, '')) || 0;
    let known = commentsCount();
    let polling = 0;
    const span = ms => {
      const m = Math.max(0, Math.round(ms / 60000));
      if (m >= 1440) return Math.floor(m / 1440) + ' gün ' + Math.floor((m % 1440) / 60) + ' sa';
      if (m >= 60) return Math.floor(m / 60) + ' sa ' + (m % 60) + ' dk';
      return Math.max(1, m) + ' dk';
    };
    const poll = async () => {
      if (document.hidden) return;
      try {
        const response = await fetch(location.pathname, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'text/html' } });
        if (!response.ok) return;
        const html = await response.text();
        const match = html.match(/class="say-y">([\d.,]+)</);
        const fresh = match ? Number(match[1].replace(/\D/g, '')) : known;
        if (fresh > known) {
          let pill = document.querySelector('.r6-yeni-yorum');
          if (!pill) {
            pill = el('a', { class: 'r6-yeni-yorum', href: '#comments' });
            pill.addEventListener('click', event => { event.preventDefault(); location.hash = 'comments'; location.reload(); });
            document.querySelector('.yorumlar h3')?.after(pill);
          }
          pill.textContent = (fresh - known) + ' yeni yorum · göster';
        }
      } catch (_) { /* ağ hatası: sonraki turda */ }
    };
    const tick = () => {
      const now = Date.now();
      let state = 'upcoming';
      if (now >= start.getTime()) state = now <= end.getTime() ? 'live' : 'ended';
      box.classList.toggle('canli', state === 'live');
      box.classList.toggle('bitti', state === 'ended');
      if (title) title.textContent = state === 'live' ? 'Canlı tartışma sürüyor' : state === 'upcoming' ? 'Canlı tartışma yakında' : 'Etkinlik sona erdi';
      if (counter) counter.textContent = state === 'upcoming' ? ' · ' + span(start - now) + ' sonra' : state === 'live' ? ' · ' + span(end - now) + ' kaldı' : '';
      if (state === 'live' && !polling) { known = commentsCount(); polling = setInterval(poll, 25000); }
      if (state !== 'live' && polling) { clearInterval(polling); polling = 0; }
      if (state === 'ended') { box.querySelector('.r6-etkinlik-dug')?.remove(); return false; }
      return true;
    };
    if (tick()) {
      const loop = setInterval(() => { if (!tick()) clearInterval(loop); }, 30000);
    }
  };

  /* ---------- 5. Çevrimdışı kaydet ---------- */
  const READING_CACHE = 'ografi-okuma-v1';
  const listKey = 'r6-cevrimdisi';
  const initOffline = () => {
    if (!('caches' in window) || !('serviceWorker' in navigator) || !navigator.serviceWorker.controller) return;
    document.querySelectorAll('[data-r6-cevrimdisi]').forEach(setupOffline);
  };
  const setupOffline = button => {
    const row = button.closest('[data-r6-cevrimdisi-satir]');
    const label = button.querySelector('[data-r6-cevrimdisi-yazi]');
    const url = new URL(button.dataset.r6Cevrimdisi, location.origin);
    const path = url.origin + url.pathname;
    const setState = saved => {
      button.classList.toggle('kayitli', saved);
      button.setAttribute('aria-pressed', String(saved));
      if (label) label.textContent = saved ? 'Çevrimdışı kayıtlı' : 'Çevrimdışı kaydet';
    };
    const show = visible => { if (row) row.hidden = !visible; else button.hidden = !visible; };
    show(true);
    caches.open(READING_CACHE).then(cache => cache.match(path)).then(hit => setState(Boolean(hit))).catch(() => show(false));
    button.addEventListener('click', async () => {
      // Menüden seçilince menü kapanır.
      const list = button.closest('[data-post-actions-list]');
      if (list) { list.hidden = true; list.closest('[data-post-actions-menu]')?.querySelector('[data-post-actions-toggle]')?.setAttribute('aria-expanded', 'false'); }
      button.disabled = true;
      try {
        const cache = await caches.open(READING_CACHE);
        const list = store.get(listKey, []).filter(item => item && item.url !== path);
        if (await cache.match(path)) {
          await cache.delete(path);
          store.set(listKey, list);
          setState(false);
          toast('success', 'Çevrimdışı kayıt kaldırıldı.');
          return;
        }
        // Oturumsuz (herkese açık) sürüm saklanır; kişisel bilgi önbelleğe girmez.
        const response = await fetch(path, { credentials: 'omit', cache: 'no-cache', redirect: 'follow' });
        if (!response.ok || response.redirected) throw new Error();
        const html = await response.clone().text();
        await cache.put(path, response);
        const assets = new Set();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        doc.querySelectorAll('link[rel="stylesheet"][href], script[src], link[rel="preload"][as="font"][href]').forEach(node => {
          try {
            const asset = new URL(node.getAttribute('href') || node.getAttribute('src'), location.origin);
            if (asset.origin === location.origin && asset.pathname.startsWith('/assets/')) assets.add(asset.href);
          } catch (_) { /* geçersiz adres */ }
        });
        await Promise.allSettled([...assets].slice(0, 40).map(async asset => {
          if (await caches.match(asset)) return;
          const res = await fetch(asset, { credentials: 'omit' });
          if (res.ok) await cache.put(asset, res);
        }));
        list.unshift({ url: path, title: button.dataset.baslik || document.title, at: Date.now() });
        const keep = list.slice(0, 30);
        store.set(listKey, keep);
        // Sınırın dışında kalan eski yazılar önbellekten de çıkar.
        await Promise.allSettled(list.slice(30).map(item => cache.delete(item.url)));
        setState(true);
        toast('success', 'Yazı çevrimdışı okumak için kaydedildi.');
      } catch (_) {
        toast('error', 'Yazı kaydedilemedi, tekrar dene.');
      } finally {
        button.disabled = false;
      }
    });
  };

  /* ---------- 6. Yazı penceresi: etkinlik alanı ve iç bağlantı önerisi ---------- */
  const pad = n => String(n).padStart(2, '0');
  const localValue = iso => {
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
  };
  const initComposer = root => {
    root.querySelectorAll('[data-r6-etkinlik-secim]:not([data-r6-hazir])').forEach(box => {
      box.dataset.r6Hazir = '1';
      const toggle = box.querySelector('[data-r6-etkinlik-ac]');
      const area = box.querySelector('[data-r6-etkinlik-alan]');
      const tz = box.querySelector('[data-r6-etkinlik-tz]');
      const inputs = [...box.querySelectorAll('input[type="datetime-local"]')];
      try { if (tz) tz.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (_) { /* sunucu saat dilimi */ }
      // Kayıtlı saat, okurun saat diliminde gösterilir (sunucu değeri yalnız yedek).
      inputs.forEach(input => { if (input.dataset.iso && tz?.value) input.value = localValue(input.dataset.iso) || input.value; });
      const sync = () => {
        const on = Boolean(toggle?.checked);
        if (area) area.hidden = !on;
        inputs.forEach(input => { input.disabled = !on; });
        if (on && inputs[0] && !inputs[0].value) {
          const d = new Date(Date.now() + 864e5);
          d.setHours(20, 0, 0, 0);
          inputs[0].value = localValue(d.toISOString());
        }
      };
      toggle?.addEventListener('change', sync);
      sync();
    });

    root.querySelectorAll('[data-r6-baglanti-oneri]:not([data-r6-hazir])').forEach(box => {
      box.dataset.r6Hazir = '1';
      const input = box.querySelector('[data-r6-baglanti-ara]');
      const list = box.querySelector('[data-r6-baglanti-liste]');
      const titleInput = box.closest('form')?.querySelector('[name="title"]');
      if (!input || !list) return;
      let timer = 0;
      let seq = 0;
      const render = items => {
        list.replaceChildren();
        if (!items.length) { list.append(el('p', { class: 'r6-baglanti-bos' }, 'İlgili yazı bulunamadı.')); return; }
        items.forEach(item => {
          const row = el('div', { class: 'r6-baglanti-satir' });
          const link = el('a', { href: item.url, target: '_blank', rel: 'noopener' }, item.title);
          const copy = el('button', { type: 'button', 'aria-label': item.title + ' bağlantısını kopyala' }, 'Kopyala');
          copy.addEventListener('click', async () => {
            try { await navigator.clipboard.writeText(item.url); toast('success', 'Bağlantı kopyalandı.'); copy.textContent = 'Kopyalandı'; }
            catch (_) { toast('error', 'Kopyalanamadı.'); }
          });
          row.append(link, copy);
          list.append(row);
        });
      };
      const search = query => {
        clearTimeout(timer);
        if (query.trim().length < 2) { list.replaceChildren(); return; }
        timer = setTimeout(async () => {
          const id = ++seq;
          try {
            const url = new URL(box.dataset.r6BaglantiOneri, location.origin);
            url.searchParams.set('q', query.trim().slice(0, 100));
            const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const items = await response.json();
            if (id === seq && Array.isArray(items)) render(items);
          } catch (_) {
            if (id === seq) { list.replaceChildren(el('p', { class: 'r6-baglanti-bos' }, 'Öneriler yüklenemedi.')); }
          }
        }, 300);
      };
      input.addEventListener('input', () => search(input.value));
      input.addEventListener('keydown', event => { if (event.key === 'Enter') event.preventDefault(); });
      // Arama boşsa başlıktaki en uzun kelimelerle öneri getirilir.
      input.addEventListener('focus', () => {
        if (input.value.trim() || !titleInput?.value) return;
        const words = titleInput.value.split(/\s+/).filter(w => w.length > 3).sort((a, b) => b.length - a.length);
        if (words[0]) { input.value = words[0]; search(words[0]); }
      });
    });
  };

  /* ---------- 7. Düzenleme geçmişi: sürüm farkı ---------- */
  const tokens = text => text.match(/\s+|[^\s]+/g) || [];
  const diff = (a, b) => {
    // Kelime düzeyinde en uzun ortak alt dizi; çok uzun metinde satır düzeyine düşer.
    const n = a.length, m = b.length;
    if (n * m > 4e6) return null;
    const dp = Array.from({ length: n + 1 }, () => new Uint32Array(m + 1));
    for (let i = n - 1; i >= 0; i--) for (let j = m - 1; j >= 0; j--) dp[i][j] = a[i] === b[j] ? dp[i + 1][j + 1] + 1 : Math.max(dp[i + 1][j], dp[i][j + 1]);
    const out = [];
    let i = 0, j = 0;
    while (i < n && j < m) {
      if (a[i] === b[j]) { out.push(['=', a[i]]); i++; j++; }
      else if (dp[i + 1][j] >= dp[i][j + 1]) out.push(['-', a[i++]]);
      else out.push(['+', b[j++]]);
    }
    while (i < n) out.push(['-', a[i++]]);
    while (j < m) out.push(['+', b[j++]]);
    return out;
  };
  const renderDiff = (before, after) => {
    const box = el('div', { class: 'r6-fark-metin' });
    const lineMode = (a, b) => {
      const parts = diff(a.split('\n'), b.split('\n')) || [...a.split('\n').map(x => ['-', x]), ...b.split('\n').map(x => ['+', x])];
      parts.forEach(([type, line]) => {
        const p = el(type === '=' ? 'span' : type === '+' ? 'ins' : 'del', {}, line);
        box.append(p, document.createTextNode('\n'));
      });
    };
    const parts = diff(tokens(before), tokens(after));
    if (!parts) { lineMode(before, after); return box; }
    let last = null, buffer = '';
    const flush = () => {
      if (!buffer) return;
      box.append(last === '=' ? document.createTextNode(buffer) : el(last === '+' ? 'ins' : 'del', {}, buffer));
      buffer = '';
    };
    parts.forEach(([type, token]) => { if (type !== last) { flush(); last = type; } buffer += token; });
    flush();
    return box;
  };
  let dialog = null;
  document.addEventListener('click', async event => {
    const trigger = event.target.closest('[data-r6-surum]');
    if (!trigger) return;
    event.preventDefault();
    event.stopPropagation();
    trigger.disabled = true;
    try {
      const response = await fetch(trigger.dataset.r6Surum, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error();
      const data = await response.json();
      if (!dialog) {
        dialog = el('dialog', { class: 'r6-fark', 'aria-labelledby': 'r6-fark-baslik' });
        document.body.append(dialog);
        dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
      }
      dialog.replaceChildren();
      const head = el('div', { class: 'r6-fark-bas' });
      head.append(el('b', { id: 'r6-fark-baslik' }, 'Sürüm karşılaştırması'));
      const closeBtn = el('button', { type: 'button', class: 'r6-fark-kapat', 'aria-label': 'Kapat' }, '×');
      closeBtn.addEventListener('click', () => dialog.close());
      head.append(closeBtn);
      const date = new Date(data.date);
      const meta = el('p', { class: 'r6-fark-bilgi' }, (data.editor || '') + (Number.isNaN(date.getTime()) ? '' : ' · ' + date.toLocaleString('tr-TR', { dateStyle: 'medium', timeStyle: 'short' })));
      const legend = el('p', { class: 'r6-fark-aciklama' });
      legend.append(el('del', {}, 'çıkarılan'), document.createTextNode(' '), el('ins', {}, 'eklenen'));
      dialog.append(head, meta, legend);
      if ((data.before?.title || '') !== (data.after?.title || '')) {
        dialog.append(el('p', { class: 'r6-fark-etiket' }, 'Başlık'), renderDiff(data.before?.title || '', data.after?.title || ''));
      }
      dialog.append(el('p', { class: 'r6-fark-etiket' }, 'Metin'));
      if ((data.before?.text || '') === (data.after?.text || '')) dialog.append(el('p', { class: 'r6-fark-bilgi' }, 'Metinde değişiklik yok (görsel, etiket ya da ayar değişmiş olabilir).'));
      else dialog.append(renderDiff(data.before?.text || '', data.after?.text || ''));
      if (typeof dialog.showModal === 'function') dialog.showModal(); else dialog.setAttribute('open', '');
    } catch (_) {
      toast('error', 'Sürüm yüklenemedi.');
    } finally {
      trigger.disabled = false;
    }
  }, true);

  /* ---------- 8. Site stilinde açılır seçim kutusu (yerel <select> gizli kalır, form onu gönderir) ---------- */
  let selectSeq = 0;
  const initSelects = root => {
    root.querySelectorAll('select[data-r6-secim]:not([data-r6-hazir])').forEach(select => {
      select.dataset.r6Hazir = '1';
      const id = 'r6Secim' + (++selectSeq);
      const wrap = el('span', { class: 'r6-secim-k' });
      const button = el('button', { type: 'button', class: 'r6-secim-dug', 'aria-haspopup': 'listbox', 'aria-expanded': 'false', 'aria-controls': id });
      const label = select.closest('label')?.querySelector('span')?.textContent?.trim();
      if (label) button.setAttribute('aria-label', label);
      const text = el('span', { class: 'r6-secim-metin' });
      button.append(text);
      button.insertAdjacentHTML('beforeend', '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>');
      const list = el('div', { class: 'menu-k r6-secim-liste', id, role: 'listbox', hidden: '' });
      const options = [...select.options].map((option, index) => {
        const item = el('button', { type: 'button', role: 'option', 'data-index': String(index), tabindex: '-1' });
        item.append(el('span', {}, option.textContent));
        item.insertAdjacentHTML('beforeend', '<svg class="r6-secim-isaret" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>');
        list.append(item);
        return item;
      });
      const sync = () => {
        text.textContent = select.options[select.selectedIndex]?.textContent || '';
        options.forEach((item, index) => {
          const on = index === select.selectedIndex;
          item.classList.toggle('secili-m', on);
          item.setAttribute('aria-selected', String(on));
        });
      };
      const close = focus => {
        list.hidden = true;
        button.setAttribute('aria-expanded', 'false');
        if (focus) button.focus();
      };
      const open = () => {
        document.querySelectorAll('.r6-secim-liste:not([hidden])').forEach(other => { if (other !== list) other.hidden = true; });
        list.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        (options[select.selectedIndex] || options[0])?.focus();
      };
      const choose = index => {
        if (select.selectedIndex !== index) {
          select.selectedIndex = index;
          select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        sync();
        close(true);
      };
      button.addEventListener('click', () => (list.hidden ? open() : close(false)));
      button.addEventListener('keydown', event => {
        if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) { event.preventDefault(); open(); }
      });
      options.forEach((item, index) => item.addEventListener('click', () => choose(index)));
      list.addEventListener('keydown', event => {
        const current = options.indexOf(document.activeElement);
        if (event.key === 'Escape') { event.preventDefault(); close(true); }
        else if (event.key === 'Tab') close(false);
        else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
          event.preventDefault();
          const next = (current + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length;
          options[next].focus();
        } else if (event.key === 'Home' || event.key === 'End') {
          event.preventDefault();
          options[event.key === 'Home' ? 0 : options.length - 1].focus();
        }
      });
      document.addEventListener('pointerdown', event => { if (!list.hidden && !wrap.contains(event.target)) close(false); });
      select.addEventListener('change', sync);
      select.classList.add('r6-secim-yerel');
      select.tabIndex = -1;
      select.setAttribute('aria-hidden', 'true');
      select.after(wrap);
      wrap.append(button, list);
      sync();
    });
  };

  /* ---------- 9. Ayarlar > Tasarım: PRO profil çerçevesi (degrade) önizlemesi ---------- */
  const initFrame = () => {
    const field = document.querySelector('[data-r6-cerceve-alan]');
    const preview = field?.querySelector('[data-r6-cerceve-onizleme]');
    if (!field || !preview) return;
    const custom = field.querySelector('[data-r6-cerceve-ozel]');
    const pickers = [...field.querySelectorAll('[data-r6-cerceve-renk]')];
    const apply = (c1, c2) => {
      if (!c1) { preview.removeAttribute('data-r6-cerceve'); return; }
      if (c1 === 'tema') { c1 = getComputedStyle(document.documentElement).getPropertyValue('--accent').trim() || '#0B5DD7'; c2 = c1; }
      preview.setAttribute('data-r6-cerceve', '');
      preview.style.setProperty('--c1', c1);
      preview.style.setProperty('--c2', c2 || c1);
      preview.style.setProperty('--cs', '64px');
      if (preview.classList.contains('harf')) preview.style.setProperty('--hb', preview.style.backgroundColor || '');
    };
    const current = () => {
      // Seçim yoksa (PRO olmayan) varsayılan çerçeve gösterilir.
      const checked = field.querySelector('input[name="avatar_frame"]:checked') || field.querySelector('input[name="avatar_frame"]');
      apply(checked?.dataset.c1 || '', checked?.dataset.c2 || '');
    };
    field.addEventListener('change', event => { if (event.target.name === 'avatar_frame') current(); });
    pickers.forEach(picker => picker.addEventListener('input', () => {
      const c1 = (pickers[0]?.value || '#8FDBFF').toUpperCase();
      const c2 = (pickers[1]?.value || c1).toUpperCase();
      if (custom) {
        custom.value = c1 + c2;
        custom.dataset.c1 = c1;
        custom.dataset.c2 = c2;
        custom.checked = true;
        custom.nextElementSibling?.style.setProperty('--c1', c1);
        custom.nextElementSibling?.style.setProperty('--c2', c2);
      }
      apply(c1, c2);
    }));
    document.querySelector('[data-r6-gorunus-form]')?.addEventListener('change', event => {
      if (event.target.name === 'accent') requestAnimationFrame(current);
    });
    current();
  };

  /* ---------- 10. Galeri hareketi: kaydırdıkça kareler ölçeklenir/solar, görsel paralaks kayar
     (fare üzerine gelince galeri kendiliğinden kaymaz) ---------- */
  const galleryStill = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const initGalleries = scope => {
    scope.querySelectorAll('[data-r6-gallery]:not([data-r6-hareket])').forEach(gallery => {
      gallery.dataset.r6Hareket = '1';
      const slides = [...gallery.querySelectorAll(':scope > .medya')];
      if (slides.length < 2) return;
      const shell = gallery.closest('[data-r6-gallery-shell]') || gallery.parentElement;
      shell.classList.add('r6-galeri-hareket');
      let frame = 0;
      const paint = () => {
        frame = 0;
        if (galleryStill) return;
        const box = gallery.getBoundingClientRect();
        const center = box.left + box.width / 2;
        slides.forEach(slide => {
          const r = slide.getBoundingClientRect();
          const d = Math.max(-1, Math.min(1, (r.left + r.width / 2 - center) / Math.max(1, box.width)));
          const a = Math.abs(d);
          slide.style.setProperty('--g-s', (1 - a * 0.1).toFixed(4));
          slide.style.setProperty('--g-o', (1 - a * 0.45).toFixed(4));
          slide.style.setProperty('--g-r', (d * -4).toFixed(3) + 'deg');
          slide.style.setProperty('--g-p', (d * -22).toFixed(2) + 'px');
          // Yandaki kare ortaya bakan kenarından küçülür: aradaki boşluk küçülmeyle açılmaz, hep aynı kalır.
          slide.style.transformOrigin = d > 0.001 ? 'left center' : (d < -0.001 ? 'right center' : 'center');
        });
      };
      const queue = () => { if (!frame) frame = requestAnimationFrame(paint); };
      gallery.addEventListener('scroll', queue, { passive: true });
      addEventListener('resize', queue, { passive: true });
      paint();

    });
  };

  const ready = fn => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn, { once: true }) : fn());
  ready(() => {
    const run = fn => { try { fn(); } catch (error) { console.error(error); } };
    run(initResume);
    run(initSelection);
    run(initEvent);
    run(initOffline);
    run(() => initComposer(document));
    run(() => initSelects(document));
    run(initFrame);
    run(() => initGalleries(document));
    // "Yaz" penceresi sonradan yüklenir: yeni eklenen form için de kur.
    new MutationObserver(records => {
      if (records.some(r => [...r.addedNodes].some(n => n.nodeType === 1 && (n.matches?.('[data-r6-etkinlik-secim],[data-r6-baglanti-oneri]') || n.querySelector?.('[data-r6-etkinlik-secim],[data-r6-baglanti-oneri]'))))) {
        initComposer(document);
      }
      if (records.some(r => [...r.addedNodes].some(n => n.nodeType === 1 && (n.matches?.('[data-r6-gallery]') || n.querySelector?.('[data-r6-gallery]'))))) {
        initGalleries(document);
      }
    }).observe(document.body, { childList: true, subtree: true });
  });
})();
