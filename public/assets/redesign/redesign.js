/*
 * Ografi yeni tasarım (DTF düzeni): arayüz davranışları.
 * Hesap menüsü ve açılır menüler, tema, bildirim paneli, arama, dokununca dalga, alt menünün zıplaması,
 * emoji tepkileri ve seçicisi, sayfa yenilemeden çalışan beğen / kaydet / takip et / abone ol formları.
 * Sunucu tarafı: config/redesign.php, App\Support\Reactions, PostInteractionController::react.
 */
(() => {
  'use strict';

  const root = document.documentElement;
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---- tema ----
  const currentTheme = () => (root.dataset.theme === 'dark' ? 'dark' : 'light');
  const syncThemeSwitches = () => {
    document.querySelectorAll('[data-r6-tema] .anahtar').forEach(el => el.classList.toggle('on', currentTheme() === 'dark'));
    document.querySelectorAll('[data-r6-tema]').forEach(el => el.setAttribute('aria-pressed', String(currentTheme() === 'dark')));
  };
  const setTheme = theme => {
    root.dataset.theme = theme;
    root.dataset.bsTheme = theme;
    root.style.colorScheme = theme;
    try { localStorage.setItem('theme', theme); } catch (error) { /* gizli pencere */ }
    syncThemeSwitches();
  };
  document.addEventListener('click', event => {
    const toggle = event.target.closest?.('[data-r6-tema]');
    if (!toggle) return;
    event.preventDefault();
    const next = currentTheme() === 'dark' ? 'light' : 'dark';
    setTheme(next);
    // Oturum açıksa seçim hesaba da yazılır (Ayarlar > Tasarım), öteki cihazlarda ve sonraki girişte de geçerli olsun.
    const url = document.querySelector('meta[name="r6-gorunus"]')?.content;
    if (url) {
      root.dataset.temaKayit = next;
      fetch(url, {
        method: 'PATCH',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
        body: JSON.stringify({ theme: next }),
      }).catch(() => {});
    }
  });
  syncThemeSwitches();

  // ---- açılır menüler: [data-r6-ac="kimlik"] düğmesi, hedefi hidden ile açılıp kapanır ----
  const openMenus = new Set();
  const closeMenu = menu => {
    menu.hidden = true;
    openMenus.delete(menu);
    document.querySelectorAll(`[data-r6-ac="${menu.id}"]`).forEach(b => b.setAttribute('aria-expanded', 'false'));
  };
  const closeAllMenus = except => openMenus.forEach(menu => { if (menu !== except) closeMenu(menu); });
  document.addEventListener('click', event => {
    const opener = event.target.closest?.('[data-r6-ac]');
    if (opener) {
      const menu = document.getElementById(opener.dataset.r6Ac);
      if (!menu) return;
      event.preventDefault();
      const willOpen = menu.hidden;
      closeAllMenus(menu);
      if (!opener.closest('.notification-dropdown')) closeNotifications(); // bildirim panelinin kendi "⋯" menüsü paneli kapatmaz
      if (willOpen) {
        menu.hidden = false;
        openMenus.add(menu);
        opener.setAttribute('aria-expanded', 'true');
        // paylaş kutusu düğmenin altına açılır; altta yer yoksa (telefonun alt menüsü ya da ekranın sonu) yukarı açılır
        const shareHost = opener.closest('.paylas-k');
        if (shareHost) {
          shareHost.classList.remove('ust-ac');
          const bottomNav = document.querySelector('.alt-menu');
          const navRect = bottomNav?.getBoundingClientRect();
          const bottomLimit = navRect && navRect.height > 0 && getComputedStyle(bottomNav).position === 'fixed' ? navRect.top : window.innerHeight;
          const headerRect = document.querySelector('header.ust')?.getBoundingClientRect();
          const topLimit = headerRect && headerRect.height > 0 ? Math.max(0, headerRect.bottom) : 0;
          const box = menu.getBoundingClientRect();
          const button = opener.getBoundingClientRect();
          if (box.bottom > bottomLimit - 8 && button.top - 6 - box.height >= topLimit + 8) shareHost.classList.add('ust-ac');
        }
      } else {
        closeMenu(menu);
      }
      return;
    }
    if (!event.target.closest?.('.menu-k')) closeAllMenus();
  });

  // ---- bildirim paneli (içeriği resources/js/bootstrap.js canlı tutar) ----
  const notificationButton = document.getElementById('notificationMenuButton');
  const notificationRoot = document.querySelector('.notification-dropdown');
  function closeNotifications() {
    if (!notificationRoot?.classList.contains('is-open')) return;
    notificationRoot.classList.remove('is-open');
    notificationButton?.setAttribute('aria-expanded', 'false');
  }
  if (notificationButton && notificationRoot) {
    notificationButton.addEventListener('click', event => {
      event.preventDefault();
      const open = !notificationRoot.classList.contains('is-open');
      closeAllMenus();
      notificationRoot.classList.toggle('is-open', open);
      notificationButton.setAttribute('aria-expanded', String(open));
    });
    notificationRoot.addEventListener('click', event => {
      if (event.target.closest('[data-notification-drawer-close]')) closeNotifications();
    });
    document.addEventListener('click', event => {
      if (!event.target.closest?.('.notification-dropdown, #notificationMenuButton')) closeNotifications();
    });
  }

  // ---- arama ----
  const searchPanel = document.getElementById('r6Ara');
  // Keep only deliberately submitted queries on this browser, scoped to the active account.
  const searchForm = searchPanel?.querySelector('form[role="search"]');
  const searchInput = searchForm?.querySelector('input[name="q"]');
  const historyCard = searchPanel?.querySelector('[data-search-history]');
  const historyList = searchPanel?.querySelector('[data-search-history-list]');
  const historyRow = searchPanel?.querySelector('[data-search-history-row]');
  const historyClear = searchPanel?.querySelector('[data-search-history-clear]');
  const historyEmpty = searchPanel?.querySelector('[data-search-history-empty]');
  const historyKey = 'ografi:recent-searches:v1:' + (searchPanel?.dataset.searchHistoryScope || 'guest');
  const historyLimit = 8;
  const liveCard = searchPanel?.querySelector('[data-live-search]');
  const liveLoading = searchPanel?.querySelector('[data-live-search-loading]');
  const liveError = searchPanel?.querySelector('[data-live-search-error]');
  const liveResults = searchPanel?.querySelector('[data-live-search-results]');
  let liveTimer, liveRequest, liveSequence = 0;
  function resetLiveSearch() {
    clearTimeout(liveTimer);
    liveRequest?.abort();
    liveRequest = null;
    liveSequence++;
    if (liveCard) liveCard.hidden = true;
    if (liveLoading) liveLoading.hidden = true;
    if (liveError) liveError.hidden = true;
    liveResults?.replaceChildren();
  }
  function queueLiveSearch() {
    resetLiveSearch();
    if (!searchInput || !liveCard || !liveLoading || !liveResults || !liveError) return;
    const query = searchInput.value.trim();
    if ([...query].length < 3 || [...query].length > 100) return;
    const sequence = liveSequence;
    liveCard.hidden = false;
    liveLoading.hidden = false;
    liveTimer = setTimeout(async () => {
      const controller = new AbortController();
      liveRequest = controller;
      try {
        const url = new URL(searchPanel.dataset.liveSearchUrl, location.origin);
        url.searchParams.set('q', query);
        const response = await fetch(url, {signal:controller.signal, credentials:'same-origin', cache:'no-store', headers:{Accept:'text/html','X-Requested-With':'XMLHttpRequest'}});
        if (!response.ok || response.redirected) throw new Error('search');
        const html = await response.text();
        if (sequence !== liveSequence) return;
        // Only same-origin server-rendered Blade markup; all user text is escaped there.
        liveResults.innerHTML = html;
      } catch (error) {
        if (error.name !== 'AbortError' && sequence === liveSequence) liveError.hidden = false;
      } finally {
        if (sequence === liveSequence) { liveLoading.hidden = true; liveRequest = null; }
      }
    }, 320);
  }
  const normalizeQuery = value => String(value).trim().replace(/\s+/gu, ' ');
  const foldQuery = value => normalizeQuery(value).toLocaleLowerCase('tr');
  const validQuery = value => typeof value === 'string' && [...value].length >= 3 && [...value].length <= 500;
  let recentQueries = [];
  function readSearchHistory() {
    try {
      const value = localStorage.getItem(historyKey);
      if (value === null) return [];
      const parsed = JSON.parse(value);
      if (!Array.isArray(parsed)) return [];
      const seen = new Set();
      return parsed.filter(validQuery).map(normalizeQuery).filter(query => {
        const key = foldQuery(query);
        if (!validQuery(query) || seen.has(key)) return false;
        seen.add(key);
        return true;
      }).slice(0, historyLimit);
    } catch { return recentQueries; }
  }
  function saveSearchHistory() {
    try {
      if (recentQueries.length) localStorage.setItem(historyKey, JSON.stringify(recentQueries));
      else localStorage.removeItem(historyKey);
    } catch { /* Search still works if storage is blocked. */ }
  }
  function renderSearchHistory() {
    if (!historyCard || !historyList || !historyRow || !searchInput || !searchForm) return;
    historyList.replaceChildren();
    historyCard.hidden = normalizeQuery(searchInput.value) !== '';
    if (historyEmpty) historyEmpty.hidden = recentQueries.length !== 0;
    if (historyClear) historyClear.hidden = recentQueries.length === 0;
    for (const query of recentQueries) {
      const row = historyRow.content.firstElementChild.cloneNode(true);
      row.querySelector('span').textContent = query;
      row.addEventListener('click', () => {
        searchInput.value = query;
        searchForm.requestSubmit();
      });
      historyList.append(row);
    }
  }
  if (searchForm && searchInput) {
    recentQueries = readSearchHistory();
    searchInput.addEventListener('input', () => { renderSearchHistory(); queueLiveSearch(); });
    const rememberQuery = (value = searchInput.value) => {
      const query = normalizeQuery(value);
      if (!validQuery(query)) return;
      recentQueries = [query, ...readSearchHistory().filter(item => foldQuery(item) !== foldQuery(query))].slice(0, historyLimit);
      saveSearchHistory();
    };
    searchForm.addEventListener('submit', () => rememberQuery());
    liveResults?.addEventListener('click', event => { if (event.target.closest?.('a[href]')) rememberQuery(); });
    historyClear?.addEventListener('click', () => {
      recentQueries = [];
      saveSearchHistory();
      renderSearchHistory();
      searchInput.focus({preventScroll:true});
    });
    window.addEventListener('storage', event => {
      if (event.key === historyKey || event.key === null) {
        recentQueries = readSearchHistory();
        renderSearchHistory();
      }
    });
    const resultsForm = document.querySelector('[data-r6-results-search]');
    const resultsInput = resultsForm?.querySelector('input[name="q"]');
    const resultsClear = resultsForm?.querySelector('[data-r6-results-clear]');
    if (resultsInput && resultsClear) {
      const syncResultsClear = () => { resultsClear.hidden = resultsInput.value === ''; };
      resultsInput.addEventListener('input', syncResultsClear);
      resultsClear.addEventListener('click', () => {
        resultsInput.value = '';
        syncResultsClear();
        resultsInput.focus({preventScroll:true});
      });
      resultsForm.addEventListener('submit', () => rememberQuery(resultsInput.value));
      syncResultsClear();
    }
    renderSearchHistory();
  }
  const openSearch = () => {
    if (!searchPanel) return;
    closeAllMenus();
    closeNotifications();
    if (searchInput) searchInput.value = '';
    resetLiveSearch();
    recentQueries = readSearchHistory();
    renderSearchHistory();
    searchPanel.classList.add('acik');
    searchPanel.setAttribute('aria-hidden', 'false');
    requestAnimationFrame(() => searchPanel.querySelector('input')?.focus());
  };
  const closeSearch = () => {
    if (!searchPanel?.classList.contains('acik')) return;
    resetLiveSearch();
    searchPanel.classList.remove('acik');
    searchPanel.setAttribute('aria-hidden', 'true');
  };
  document.addEventListener('click', event => {
    if (event.target.closest?.('[data-r6-ara], [data-modal-btn="search"]')) {
      event.preventDefault();
      openSearch();
      return;
    }
    if (searchPanel?.classList.contains('acik') && event.target === searchPanel) closeSearch();
    // eski sayfalardaki giriş penceresi düğmesi: giriş sayfasına git
    const login = event.target.closest?.('[data-modal-btn="login"]');
    if (login && login.dataset.r6Giris) {
      event.preventDefault();
      window.location.href = login.dataset.r6Giris;
    }
  });

  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    closeAllMenus();
    closeNotifications();
    closeSearch();
    closePicker();
  });

  // ---- dokununca dalga (dtf.ru'nun ripple'ı) ----
  const RIPPLE = '.tepki :is(a,button),.ye-t,.nav a,.alt-menu a,.tel-sekme .idug';
  const RIPPLE_CENTER = '.alt-menu a,.tel-sekme .idug';
  document.addEventListener('pointerdown', event => {
    if (event.button > 0 || reduceMotion()) return;
    const host = event.target.closest?.(RIPPLE);
    if (!host) return;
    const r = host.getBoundingClientRect();
    const d = 2 * Math.max(r.width, r.height);
    const center = host.matches(RIPPLE_CENTER);
    const x = center ? r.width / 2 : event.clientX - r.left;
    const y = center ? r.height / 2 : event.clientY - r.top;
    const wave = document.createElement('span');
    wave.className = 'dalga';
    wave.style.cssText = `left:${x}px;top:${y}px;width:${d}px;height:${d}px`;
    host.insertBefore(wave, host.firstChild);
    wave.addEventListener('animationend', () => wave.remove());
  }, true);

  // ---- telefonun alt menüsü: dokununca zıplar ----
  const bounce = el => { el.classList.remove('zipla'); void el.offsetWidth; el.classList.add('zipla'); };
  document.addEventListener('click', event => {
    const link = event.target.closest?.('.alt-menu a');
    if (!link || reduceMotion()) return;
    bounce(link.parentNode);
    bounce(link);
  });
  document.addEventListener('animationend', event => {
    event.target.closest?.('.zipla')?.classList.remove('zipla');
  }, true);

  // ---- istek yardımcısı ----
  const send = async (form, extra = {}) => {
    const body = new FormData(form);
    Object.entries(extra).forEach(([k, v]) => body.set(k, v));
    const response = await fetch(form.action, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
      body,
    });
    if (response.status === 401 || response.status === 419) {
      window.location.reload();
      throw new Error('oturum');
    }
    if (!response.ok) throw new Error(String(response.status));
    const type = response.headers.get('content-type') || '';
    return type.includes('application/json') ? response.json() : {};
  };

  // ---- tepkiler ----
  const groups = (() => {
    try { return JSON.parse(document.getElementById('r6-tepki-gruplari')?.textContent || '[]'); } catch { return []; }
  })();
  const SEARCH_ICON = '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';
  const escapeHtml = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const customReactions = (() => {
    try { return JSON.parse(document.getElementById('r6-custom-reactions')?.textContent || '{}'); } catch { return {}; }
  })();
  const reactionItem = token => customReactions.items?.[token];
  const reactionLabel = token => reactionItem(token)?.name || token;
  const reactionHtml = token => {
    const item = reactionItem(token);
    if (item?.url) return '<img class="r6-custom-reaction" src="' + escapeHtml(item.url) + '" alt="' + escapeHtml(item.name) + '">';
    return escapeHtml(item?.symbol || token);
  };
  const lockedReaction = token => {
    const item = reactionItem(token);
    return item && (!item.active || (item.pro && !customReactions.pro));
  };
  const gem = '<span class="r6-reaction-gem"><svg viewBox="0 0 660 200" role="img" aria-label="PRO" xmlns="http://www.w3.org/2000/svg"><rect width="660" height="200" rx="40" fill="#0062F5"/><g transform="translate(30 30)" fill="#FFFFFF" fill-rule="evenodd"><path d="M14 10 H160 Q200 10 200 48 V58 Q200 96 160 96 H64 V118 Q64 130 52 130 H14 Q2 130 2 118 V22 Q2 10 14 10 Z M64 50 H148 Q153 50 153 55 Q153 60 148 60 H64 Q59 60 59 55 Q59 50 64 50 Z"/><path d="M218 10 H364 Q404 10 404 48 V58 Q404 87 372 94 L402 122 Q410 130 398 130 H342 Q334 130 328 124 L296 96 H268 V118 Q268 130 256 130 H218 Q206 130 206 118 V22 Q206 10 218 10 Z M268 50 H352 Q357 50 357 55 Q357 60 352 60 H268 Q263 60 263 55 Q263 50 268 50 Z"/><path d="M450 10 H558 Q598 10 598 50 V90 Q598 130 558 130 H450 Q410 130 410 90 V50 Q410 10 450 10 Z M470 50 H538 Q548 50 548 60 V80 Q548 90 538 90 H470 Q460 90 460 80 V60 Q460 50 470 50 Z"/></g></svg></span>';
  const upgradeReactions = () => { window.location.assign(customReactions.upgrade || '/pro'); };
  const formatCount = n => {
    if (n >= 1000000) return (Math.round(n / 100000) / 10).toLocaleString('tr-TR') + ' M';
    if (n >= 10000) return Math.round(n / 1000).toLocaleString('tr-TR') + ' B';
    if (n >= 1000) return (Math.round(n / 100) / 10).toLocaleString('tr-TR') + ' B';
    return String(n);
  };
  const pop = el => { if (reduceMotion()) return; el.classList.remove('zipla-t'); void el.offsetWidth; el.classList.add('zipla-t'); };

  // .tepkiler[data-r6-tepki] : yazı tepkileri; .ye[data-r6-tepki] : yorum tepkileri
  const renderPostReactions = (box, list, mine) => {
    const form = box.querySelector('form.tepki');
    const add = form.querySelector('.tepki-ekle');
    form.querySelectorAll('button[data-emo]').forEach(b => b.remove());
    list.forEach(({ emoji, count }) => {
      const b = document.createElement('button');
      b.type = 'submit';
      b.name = 'emoji';
      b.value = emoji;
      b.dataset.emo = emoji;
      if (emoji === mine) b.classList.add('secili');
      b.setAttribute('aria-pressed', String(emoji === mine));
      b.setAttribute('aria-label', `${reactionLabel(emoji)} ${count}`);
      b.innerHTML = `<i class="emo">${reactionHtml(emoji)}</i>${escapeHtml(formatCount(count))}`;
      form.insertBefore(b, add);
    });
    box.dataset.r6Benim = mine || '';
  };
  const renderCommentReactions = (box, list, mine) => {
    const main = box.querySelector('.ye-tepki');
    if (!main) return;
    const total = list.reduce((s, r) => s + r.count, 0);
    const top = mine || list[0]?.emoji || main.dataset.emo || '❤️';
    main.dataset.emo = top;
    main.classList.toggle('secili', Boolean(mine));
    main.setAttribute('aria-pressed', String(Boolean(mine)));
    main.querySelector('.emo').innerHTML = reactionHtml(top);
    main.querySelector('.say').textContent = total ? formatCount(total) : '';
    box.dataset.r6Benim = mine || '';
  };

  const optimistic = (box, emoji) => {
    const mine = box.dataset.r6Benim || '';
    const list = JSON.parse(box.dataset.r6Ozet || '[]');
    const counts = new Map(list.map(r => [r.emoji, r.count]));
    let next = emoji;
    if (mine) counts.set(mine, (counts.get(mine) || 1) - 1);
    if (mine === emoji) next = '';
    else counts.set(emoji, (counts.get(emoji) || 0) + 1);
    const updated = [...counts].filter(([, c]) => c > 0).map(([e, c]) => ({ emoji: e, count: c }))
      .sort((a, b) => b.count - a.count);
    return { list: updated, mine: next, before: { list, mine } };
  };

  // ---- tepki animasyonu (dtf gibi): seçilen emojiden birkaç kopya haptan yukarı uçup söner, değişen sayılar yuvarlanır ----
  // Hareket azaltılmak istenmişse (prefers-reduced-motion) hiçbiri çalışmaz. Uçanlar üst çubuğun altında kalır.
  const burst = (pill, emoji) => {
    if (reduceMotion() || !pill || !emoji) return;
    const at = (pill.querySelector('.emo') || pill).getBoundingClientRect();
    const layer = document.createElement('div');
    layer.className = 'tepki-patlama';
    layer.setAttribute('aria-hidden', 'true');
    layer.style.left = `${at.left + at.width / 2}px`;
    layer.style.top = `${at.top + at.height / 2}px`;
    document.body.appendChild(layer);
    const count = 6;
    let left = count;
    for (let i = 0; i < count; i++) {
      const p = document.createElement('i');
      p.className = 'emo';
      p.innerHTML = reactionHtml(emoji);
      const size = Math.round(18 + Math.random() * 14);
      p.style.cssText = `font-size:${size}px;width:${size + 6}px;height:${size + 6}px;line-height:${size + 6}px`;
      layer.appendChild(p);
      const dx = Math.round((Math.random() - 0.5) * 110);
      const dy = -Math.round(70 + Math.random() * 90);
      const rot = Math.round((Math.random() - 0.5) * 40);
      p.animate([
        { transform: 'translate(-50%, -50%) scale(.5)', opacity: 0 },
        { transform: `translate(calc(-50% + ${Math.round(dx * 0.25)}px), calc(-50% + ${Math.round(dy * 0.2)}px)) scale(1)`, opacity: 1, offset: 0.18 },
        { transform: `translate(calc(-50% + ${dx}px), calc(-50% + ${dy}px)) rotate(${rot}deg) scale(1.15)`, opacity: 0 },
      ], { duration: 850 + Math.random() * 350, delay: i * 45 + Math.random() * 60, easing: 'cubic-bezier(.2,.7,.3,1)', fill: 'both' })
        .finished.catch(() => {}).finally(() => { if (--left === 0) layer.remove(); });
    }
  };
  const rollCount = (pill, from, to) => {
    if (reduceMotion() || !pill || !from || from === to) return; // yeni hap yuvarlanmaz, yalnız zıplar
    const node = [...pill.childNodes].find(n => n.nodeType === 3 && n.textContent.trim());
    if (!node) return;
    const wrap = document.createElement('span');
    wrap.className = 'say-don';
    const was = document.createElement('span');
    const now = document.createElement('span');
    was.textContent = formatCount(from);
    now.textContent = formatCount(to);
    wrap.append(was, now);
    node.replaceWith(wrap);
    const up = to > from;
    const opts = { duration: 320, easing: 'cubic-bezier(.2,.7,.3,1)', fill: 'both' };
    was.animate([{ transform: 'translateY(0)', opacity: 1 }, { transform: `translateY(${up ? '-100%' : '100%'})`, opacity: 0 }], opts);
    now.animate([{ transform: `translateY(${up ? '100%' : '-100%'})`, opacity: 0 }, { transform: 'translateY(0)', opacity: 1 }], opts)
      .finished.then(() => { if (wrap.isConnected) wrap.replaceWith(document.createTextNode(formatCount(to))); }).catch(() => {});
  };
  // from: emojilerin uçacağı yer (verilmezse tepki satırındaki hap; yüzen hapın kalbi kendini verir)
  const animateReaction = (box, before, after, mine, from) => {
    const was = new Map(before.map(r => [r.emoji, r.count]));
    after.forEach(r => rollCount(box.querySelector(`button[data-emo="${CSS.escape(r.emoji)}"]`), was.get(r.emoji) || 0, r.count));
    if (mine) burst(from || box.querySelector(`button[data-emo="${CSS.escape(mine)}"]`), mine);
  };
  const sameReactions = (a, b) => {
    const key = list => JSON.stringify([...list].map(r => [r.emoji, r.count]).sort((x, y) => (x[0] < y[0] ? -1 : 1)));
    return key(a) === key(b);
  };

  const react = async (box, emoji, from) => {
    if (box.dataset.r6Mesgul) return;
    // Membership may have changed since the page loaded; the server decides access.
    if (reactionItem(emoji) && !reactionItem(emoji).active && box.dataset.r6Benim !== emoji) return;
    const form = box.querySelector('form');
    if (!form) return;
    const comment = box.classList.contains('ye');
    const render = comment ? renderCommentReactions : renderPostReactions;
    const guess = optimistic(box, emoji);
    render(box, guess.list, guess.mine);
    box.dataset.r6Ozet = JSON.stringify(guess.list);
    const chosen = box.querySelector(`[data-emo="${CSS.escape(guess.mine)}"]`);
    if (chosen) pop(chosen);
    if (!comment) animateReaction(box, guess.before.list, guess.list, guess.mine, from);
    box.dataset.r6Mesgul = '1';
    try {
      const data = await send(form, { emoji });
      // sunucunun sonucu tahminle aynıysa yeniden çizilmez (sayının yuvarlanması yarıda kesilmesin)
      if (Array.isArray(data.reactions) && !(sameReactions(data.reactions, guess.list) && (data.emoji || '') === guess.mine)) {
        render(box, data.reactions, data.emoji || '');
        box.dataset.r6Ozet = JSON.stringify(data.reactions);
      } else if (Array.isArray(data.reactions)) {
        box.dataset.r6Ozet = JSON.stringify(data.reactions);
      }
    } catch (error) {
      if (error.message === 'oturum') return;
      render(box, guess.before.list, guess.before.mine);
      box.dataset.r6Ozet = JSON.stringify(guess.before.list);
      if (error.message === '403' && reactionItem(emoji)?.pro) {
        if (!customReactions.pro) { upgradeReactions(); return; }
        window.ografiToast.warning('PRO tepkisi sunucu tarafından reddedildi. Üyeliğini ve e-posta doğrulamanı kontrol et.');
      } else {
        window.ografiToast.warning('Tepki kaydedilemedi. Lütfen tekrar deneyin.');
      }
    } finally {
      delete box.dataset.r6Mesgul;
    }
  };

  // Reaction identities: hover on desktop, long press on touch, context menu or Shift+Enter.
  const viewerPill = el => el?.closest?.('[data-r6-viewers] .tepki [data-emo]');
  let viewerPopup = null, viewerAnchor = null, viewerTimer = null, viewerCloseTimer = null;
  let viewerTouch = null, suppressViewerClick = false;
  const closeViewers = () => {
    clearTimeout(viewerTimer); clearTimeout(viewerCloseTimer);
    viewerPopup?.remove(); viewerPopup = null; viewerAnchor = null;
  };
  const showViewers = async anchor => {
    if (!anchor?.isConnected) return;
    closeViewers();
    viewerAnchor = anchor;
    const box = anchor.closest('[data-r6-viewers]');
    const popup = document.createElement('div');
    viewerPopup = popup;
    popup.className = 'r6-reaction-viewers';
    popup.setAttribute('role','dialog');
    popup.setAttribute('aria-label','Tepki verenler');
    const heading = document.createElement('div');
    heading.className = 'r6-viewers-head';
    heading.innerHTML = '<i class="emo">' + reactionHtml(anchor.dataset.emo) + '</i><b>Tepki verenler</b>';
    const close = document.createElement('button');
    close.type = 'button'; close.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>'; close.setAttribute('aria-label','Kapat');
    close.onclick = closeViewers; heading.append(close); popup.append(heading);
    const body = document.createElement('div'); body.className = 'r6-viewers-body'; popup.append(body);
    document.body.append(popup);
    const position = () => {
      if (window.matchMedia('(max-width: 700px)').matches) {
        popup.classList.add('r6-viewers-mobile');
        popup.style.left = '';
        popup.style.top = '';
        return;
      }
      const rect = anchor.getBoundingClientRect();
      popup.style.left = Math.max(8,Math.min(rect.left,document.documentElement.clientWidth-popup.offsetWidth-8))+'px';
      popup.style.top = Math.max(8, rect.bottom+7+popup.offsetHeight <= window.innerHeight-8 ? rect.bottom+7 : rect.top-popup.offsetHeight-7)+'px';
    };
    const locked = () => {
      body.replaceChildren();
      const note = document.createElement('p'); note.textContent = 'Tepki verenler listesi PRO üyelerine özeldir.';
      const link = document.createElement('a'); link.className='r6-viewers-upgrade'; link.href=customReactions.upgrade || '/pro'; link.textContent='PRO’yu incele';
      const proDialog = document.getElementById('r6AdProDialog');
      if (proDialog && typeof proDialog.showModal === 'function') {
        link.setAttribute('data-ad-pro-open', '');
        link.setAttribute('aria-haspopup', 'dialog');
        link.setAttribute('aria-controls', 'r6AdProDialog');
        link.addEventListener('click', () => {
          clearTimeout(viewerCloseTimer);
          // Let the existing delegated PRO opener run before removing its trigger.
          queueMicrotask(() => { if (proDialog.open && viewerPopup === popup) closeViewers(); });
        });
      }
      body.append(note,link); position();
    };
    popup.addEventListener('pointerenter',()=>clearTimeout(viewerCloseTimer));
    popup.addEventListener('pointerleave',()=>{if(matchMedia('(hover:hover)').matches) viewerCloseTimer=setTimeout(closeViewers,220)});
    position();
    if (!customReactions.pro) {locked();return;}
    let page = 1, busy = false;
    const load = async () => {
      if(busy || viewerPopup!==popup)return;
      busy=true;
      body.querySelector('.r6-viewers-more')?.remove();
      const status=document.createElement('p');status.textContent='Yükleniyor…';body.append(status);
      try {
        const url=new URL(box.dataset.r6Viewers,location.origin);
        url.searchParams.set('emoji',anchor.dataset.emo);url.searchParams.set('page',String(page));
        const res=await fetch(url,{credentials:'same-origin',headers:{Accept:'application/json'},cache:'no-store'});
        if(viewerPopup!==popup)return;
        if(res.status===403||res.status===401){locked();return;}
        if(!res.ok)throw Error('request');
        const data=await res.json();status.remove();
        for(const user of data.users||[]){
          const a=document.createElement('a');a.className='r6-viewers-user';a.href=user.url;
          const img=document.createElement('img');img.src=user.avatar;img.alt='';img.width=30;img.height=30;
          if(Array.isArray(user.frame)){img.setAttribute('data-r6-cerceve','');img.style.setProperty('--c1',user.frame[0]);img.style.setProperty('--c2',user.frame[1]);img.style.setProperty('--cs','30px');}
          const name=document.createElement('span');name.textContent=user.name;a.append(img,name);body.append(a);
        }
        if(page===1&&!data.users?.length){status.textContent='Gösterilebilecek kullanıcı yok.';body.append(status);}
        if(data.more){const more=document.createElement('button');more.type='button';more.className='r6-viewers-more';more.textContent='Daha fazla göster';more.onclick=()=>{page++;load();};body.append(more);}
      }catch{status.textContent='Liste yüklenemedi.';}finally{busy=false;if(viewerPopup===popup)position();}
    };
    load();
  };
  document.addEventListener('pointerover',e=>{
    const pill=viewerPill(e.target);
    if(e.pointerType!=='mouse'||!pill||pill.contains(e.relatedTarget))return;
    if(pill===viewerAnchor){clearTimeout(viewerCloseTimer);return;}
    closeViewers();viewerTimer=setTimeout(()=>showViewers(pill),450);
  });
  document.addEventListener('pointerout',e=>{
    const pill=viewerPill(e.target);
    if(e.pointerType!=='mouse'||!pill||pill.contains(e.relatedTarget))return;
    clearTimeout(viewerTimer);
    if(viewerAnchor===pill)viewerCloseTimer=setTimeout(closeViewers,250);
  });
  document.addEventListener('pointerdown',e=>{
    const pill=viewerPill(e.target);
    if(!viewerPopup?.contains(e.target)&&pill!==viewerAnchor)closeViewers();
    suppressViewerClick=false;
    if(e.pointerType==='mouse'||!pill)return;
    viewerTouch={id:e.pointerId,x:e.clientX,y:e.clientY};
    viewerTimer=setTimeout(()=>{suppressViewerClick=true;showViewers(pill)},500);
  });
  document.addEventListener('pointermove',e=>{if(viewerTouch?.id===e.pointerId&&Math.hypot(e.clientX-viewerTouch.x,e.clientY-viewerTouch.y)>8){clearTimeout(viewerTimer);viewerTouch=null;}});
  ['pointerup','pointercancel'].forEach(type=>document.addEventListener(type,e=>{if(viewerTouch?.id===e.pointerId){clearTimeout(viewerTimer);viewerTouch=null;}}));
  document.addEventListener('contextmenu',e=>{const pill=viewerPill(e.target);if(pill){e.preventDefault();showViewers(pill);}});
  document.addEventListener('click',e=>{if(suppressViewerClick&&viewerPill(e.target)){e.preventDefault();e.stopImmediatePropagation();suppressViewerClick=false;}else if(viewerPill(e.target)){closeViewers();}},true);
  document.addEventListener('keydown',e=>{if(e.key==='Escape')closeViewers();if(e.shiftKey&&e.key==='Enter'&&viewerPill(e.target)){e.preventDefault();showViewers(viewerPill(e.target));}});
  window.addEventListener('resize',closeViewers);
  window.addEventListener('scroll',e=>{if(viewerPopup&&!viewerPopup.contains(e.target))closeViewers();},true);

  // seçici
  let picker = null;
  function closePicker() { picker?.remove(); picker = null; }
  const pickerHtml = () => {
    let html = `<div class="ts-bas"><button type="button" class="ts-sekme ts-ara" data-reaction-search-open aria-label="Tepki ara">${SEARCH_ICON}</button><div class="ts-kay">`;
    groups.forEach((g, i) => {
      html += `<span class="ts-sekme${i ? '' : ' aktif'}" data-b="${i}" title="${escapeHtml(g.name)}"><i class="emo">${reactionHtml(g.icon || g.items[0])}</i>${g.pro ? gem : ''}</span>`;
    });
    html += '</div></div><div class="ts-liste">';
    groups.forEach((g, i) => {
      html += `<div class="ts-grup" data-b="${i}"><div class="ts-baslik">${escapeHtml(g.name)}${g.pro ? gem : ''}${g.pro && !customReactions.pro ? '<a class="r6-reaction-upgrade" href="' + escapeHtml(customReactions.upgrade || '/pro') + '">Kilidi aç</a>' : ''}</div><div class="ts-izgara">`
        + g.items.map(e => `<a role="button" tabindex="0" data-emo="${escapeHtml(e)}" aria-label="${escapeHtml(reactionLabel(e))}"><i class="emo">${reactionHtml(e)}</i>${reactionItem(e)?.pro ? gem : ''}</a>`).join('')
        + '</div></div>';
    });
    return html + '</div>';
  };
  const emojiSearchTerms = {
    '❤️':'kalp aşk sevgi heart love','😂':'gülmek kahkaha laugh joy','🤣':'kahkaha gülmek rofl','🔥':'ateş fire','👍':'beğeni başparmak like thumbs up','👎':'beğenmeme dislike thumbs down','😮':'şaşkın wow','🤔':'düşünme think','😢':'üzgün ağlamak cry sad','😭':'ağlamak cry','👀':'göz eyes','😎':'güneş gözlüğü cool','😐':'ifadesiz neutral','😡':'kızgın öfke angry','🍿':'patlamış mısır popcorn','👏':'alkış clap','🎉':'kutlama parti party','😀':'gülümseme mutlu smile','😄':'mutlu gülümseme smile','😁':'gülümseme grin','😍':'aşk kalp love','🥰':'sevgi love','😘':'öpücük kiss','🐱':'kedi cat','😺':'kedi cat','😹':'kedi cat','😻':'kedi cat','🐶':'köpek dog','🐸':'kurbağa frog','🚀':'roket rocket','💎':'elmas diamond','⭐':'yıldız star','🎁':'hediye gift','🎂':'pasta cake'
  };
  const normalizeReactionSearch = value => String(value || '').toLocaleLowerCase('tr').normalize('NFD').replace(/\p{M}/gu,'');
  const filterReactionPicker = (p, query) => {
    const q = normalizeReactionSearch(query.trim());
    let total = 0;
    p.querySelectorAll('.ts-grup').forEach(group => {
      const g = groups[Number(group.dataset.b)];
      let matches = 0;
      group.querySelectorAll('[data-emo]').forEach(item => {
        const token = item.dataset.emo;
        const terms = normalizeReactionSearch([token, reactionLabel(token), g?.name, emojiSearchTerms[token]].join(' '));
        const visible = !q || q.split(/\s+/).every(word => terms.includes(word));
        item.hidden = !visible;
        if (visible) matches++;
      });
      group.hidden = !matches;
      total += matches;
    });
    const empty = p.querySelector('.r6-reaction-search-empty');
    if (empty) empty.hidden = total > 0 || !q;
    p.querySelector('.ts-liste').scrollTop = 0;
  };
  const toggleReactionSearch = (p, open) => {
    const header = p.querySelector('.ts-bas');
    if (open) {
      if (p.querySelector('.r6-reaction-search')) return;
      header.hidden = true;
      const bar = document.createElement('div');
      bar.className = 'r6-reaction-search';
      bar.innerHTML = '<input type="search" placeholder="Ara" aria-label="Emoji veya GIF ara" autocomplete="off"><button type="button" data-reaction-search-close>İptal</button>';
      header.after(bar);
      const empty = document.createElement('p');
      empty.className = 'r6-reaction-search-empty';
      empty.hidden = true;
      empty.textContent = 'Sonuç bulunamadı.';
      p.querySelector('.ts-liste').append(empty);
      const input = bar.querySelector('input');
      input.addEventListener('input', () => filterReactionPicker(p, input.value));
      input.addEventListener('keydown', e => { if (e.key === 'Escape') { e.stopPropagation(); toggleReactionSearch(p,false); } if(e.key === 'Enter') e.preventDefault(); });
      input.focus({preventScroll:true});
    } else {
      p.querySelector('.r6-reaction-search')?.remove();
      p.querySelector('.r6-reaction-search-empty')?.remove();
      header.hidden = false;
      filterReactionPicker(p,'');
      header.querySelector('[data-reaction-search-open]')?.focus({preventScroll:true});
    }
  };
  const placePicker = (p, anchor, box) => {
    const r = anchor.getBoundingClientRect();
    const q = box.getBoundingClientRect();
    const w = p.offsetWidth;
    const h = p.offsetHeight;
    const vw = document.documentElement.clientWidth;
    const x = Math.max(8, Math.min(r.left + r.width / 2 - w / 2, vw - w - 8));
    const above = r.top - h - 8 >= 68;
    p.style.left = `${x - q.left}px`;
    p.style.top = `${(above ? r.top - h - 8 : r.bottom + 8) - q.top}px`;
    p.classList.toggle('ustte', above);
  };
  const markTab = (p, b) => p.querySelectorAll('.ts-sekme[data-b]').forEach(t => t.classList.toggle('aktif', +t.dataset.b === b));

  document.addEventListener('click', event => {
    const el = event.target;
    if (!el.closest) return;

    const searchOpen = el.closest('[data-reaction-search-open]');
    const searchClose = el.closest('[data-reaction-search-close]');
    if (searchOpen || searchClose) {
      event.preventDefault();
      const p = (searchOpen || searchClose).closest('.tepki-sec');
      if (p === picker) toggleReactionSearch(p, Boolean(searchOpen));
      return;
    }
    const tab = el.closest('.ts-sekme[data-b]');
    if (tab) {
      event.preventDefault();
      const list = tab.closest('.tepki-sec').querySelector('.ts-liste');
      const group = list.querySelector(`.ts-grup[data-b="${tab.dataset.b}"]`);
      list.scrollTop = group.offsetTop - list.offsetTop;
      markTab(tab.closest('.tepki-sec'), +tab.dataset.b);
      return;
    }

    const choice = el.closest('.tepki-sec [data-emo]');
    if (choice) {
      event.preventDefault();
      const box = choice.closest('[data-r6-tepki]');
      closePicker();
      if (!box.querySelector('form')) {
        window.location.assign(box.querySelector('a.tepki-ekle')?.href || '/login');
        return;
      }
      react(box, choice.dataset.emo);
      return;
    }

    const add = el.closest('[data-r6-tepki] .tepki-ekle, [data-r6-tepki] .ye-t.ekle');
    if (add) {
      const box = add.closest('[data-r6-tepki]');
      if (!box.querySelector('form') && !add.matches('a.tepki-ekle')) return;
      event.preventDefault();
      const wasOpen = picker && picker.parentNode === box;
      closePicker();
      if (wasOpen) return;
      picker = document.createElement('div');
      picker.className = 'tepki-sec';
      picker.setAttribute('role', 'dialog');
      picker.setAttribute('aria-label', 'Tepki seç');
      picker.innerHTML = pickerHtml();
      box.appendChild(picker);
      placePicker(picker, add, box);
      return;
    }

    const pill = el.closest('[data-r6-tepki] button[data-emo], [data-r6-tepki] .ye-tepki[data-emo]');
    if (pill) {
      const box = pill.closest('[data-r6-tepki]');
      if (!box.querySelector('form')) return;
      event.preventDefault();
      closePicker();
      react(box, pill.dataset.emo);
      return;
    }

    if (picker && !el.closest('.tepki-sec')) closePicker();
  });
  document.addEventListener('keydown', event => {
    if ((event.key === 'Enter' || event.key === ' ') && event.target.matches?.('.tepki-sec [data-emo]')) {
      event.preventDefault();
      event.target.click();
    }
  });
  document.addEventListener('scroll', event => {
    const list = event.target;
    if (!list.classList?.contains('ts-liste')) return;
    let b = 0;
    list.querySelectorAll('.ts-grup').forEach(g => { if (g.offsetTop - list.offsetTop <= list.scrollTop + 8) b = +g.dataset.b; });
    markTab(list.closest('.tepki-sec'), b);
  }, true);
  window.addEventListener('resize', closePicker);

  // ---- aç / kapa formları: kaydet, takip et, abone ol (sayfa yenilenmez) ----
  // <form data-r6-gecis data-r6-acik="Abonesin" data-r6-kapali="Abone ol" data-r6-durum="0|1" data-r6-alan="subscribed">
  document.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-r6-gecis]') || event.defaultPrevented) return;
    event.preventDefault();
    if (form.dataset.r6Mesgul || form.closest('[data-card-subscription]')?.querySelector('[data-card-sub-bell]:disabled')) return;
    const wasOn = form.dataset.r6Durum === '1';
    const apply = on => {
      const targets = ['subscribed', 'following'].includes(form.dataset.r6Alan)
        ? Array.from(document.querySelectorAll('form[data-r6-gecis]')).filter(peer => peer.dataset.r6Alan === form.dataset.r6Alan && peer.action === form.action)
        : [form];
      if (!targets.includes(form)) targets.push(form);
      targets.forEach(target => {
        target.dataset.r6Durum = on ? '1' : '0';
        const header = target.closest('[data-card-subscription]')?.closest('[data-member-post-actions]');
        const postMenu = header?.querySelector('[data-member-post-menu]');
        if (postMenu) {
          const unsubscribeItem = postMenu.querySelector('[data-card-unsubscribe-item]');
          if (unsubscribeItem) unsubscribeItem.hidden = !on;
          if (postMenu.hasAttribute('data-follow-only')) {
            postMenu.hidden = !on;
            if (!on) {
              if (postMenu.matches('details')) postMenu.open = false;
              const list = postMenu.querySelector('[data-post-actions-list]');
              if (list) list.hidden = true;
              postMenu.querySelector('[data-post-actions-toggle]')?.setAttribute('aria-expanded','false');
            }
          }
        }
      const button = target.querySelector('button');
      if (!button) return;
      button.classList.toggle('oldu', on);
      button.classList.toggle('secili', on && button.hasAttribute('data-r6-secili'));
      button.setAttribute('aria-pressed', String(on));
      const label = button.querySelector('.yazi-t');
      const text = on ? target.dataset.r6Acik : target.dataset.r6Kapali;
      if (label && text) label.textContent = text;
      if (text) button.setAttribute('aria-label', text);
      const icon = on ? target.dataset.r6IkonAcik : target.dataset.r6IkonKapali;
      const svg = button.querySelector('svg');
      if (icon && svg) svg.outerHTML = icon;
      button.querySelector('svg')?.classList.toggle('kayitli', on && target.hasAttribute('data-r6-dolu'));
      });
    };
    apply(!wasOn);
    form.dataset.r6Mesgul = '1';
    try {
      const data = await send(form);
      const field = form.dataset.r6Alan;
      if (field && typeof data[field] === 'boolean') apply(data[field]);
      if (field === 'following' && typeof data.notifications === 'boolean') {
        document.querySelectorAll('[data-card-subscription]').forEach(group => {
          if (group.querySelector('form')?.action !== form.action) return;
          const bell = group.querySelector('[data-card-sub-bell]');
          if (!bell) return;
          bell.setAttribute('aria-pressed', String(data.notifications));
          bell.setAttribute('aria-label', data.notifications ? 'Bildirimleri kapat' : 'Bildirimleri aç');
        });
      }
    } catch (error) {
      if (error.message !== 'oturum') apply(wasOn);
    } finally {
      delete form.dataset.r6Mesgul;
    }
  });

  // ---- bağlantıyı kopyala ----
  document.addEventListener('click', async event => {
    const button = event.target.closest?.('[data-r6-kopyala]');
    if (!button) return;
    event.preventDefault();
    const url = button.dataset.r6Kopyala;
    try {
      if (navigator.share && window.matchMedia('(max-width: 700px)').matches) {
        await navigator.share({ url });
      } else {
        await navigator.clipboard.writeText(url);
        const label = button.querySelector('span');
        if (label) {
          const before = label.textContent;
          label.textContent = 'Bağlantı kopyalandı';
          setTimeout(() => { label.textContent = before; }, 1600);
        }
      }
    } catch (error) { /* vazgeçildi */ }
    closeAllMenus();
  });
  // ---- sekmeler: [data-r6-sekme="x"] bağlantısı aynı sayfadaki [data-r6-panel="x"]'i gösterir (yenilemeden; adres güncellenir) ----
  document.addEventListener('click', event => {
    const tab = event.target.closest?.('[data-r6-sekme]');
    if (!tab || event.metaKey || event.ctrlKey || event.shiftKey) return;
    const panel = document.querySelector(`[data-r6-panel="${tab.dataset.r6Sekme}"]`);
    if (!panel) return;
    event.preventDefault();
    document.querySelectorAll('[data-r6-sekme]').forEach(t => {
      const on = t === tab;
      t.classList.toggle('aktif', on);
      t.setAttribute('aria-selected', String(on));
    });
    document.querySelectorAll('[data-r6-panel]').forEach(p => { p.hidden = p !== panel; });
    try { history.replaceState(null, '', tab.href); } catch (error) { /* eski tarayıcı */ }
  });

  // ---- "Daha fazla göster": aynı kutudaki gizli öğeleri açar ----
  document.addEventListener('click', event => {
    const more = event.target.closest?.('[data-r6-daha]');
    if (!more) return;
    const box = more.closest('[data-r6-daha-k]');
    if (!box) return;
    event.preventDefault();
    box.querySelectorAll('[data-r6-gizli]').forEach(el => { el.hidden = false; });
    more.remove();
  });

  // ---- Sol menü kanalları: "Tümünü göster" / "Daha az göster"; seçim tarayıcıda saklanır ----
  document.addEventListener('click', event => {
    const btn = event.target.closest?.('[data-r6-tumu]');
    if (!btn) return;
    const box = btn.closest('[data-r6-tumu-k]');
    if (!box) return;
    const open = btn.getAttribute('aria-expanded') !== 'true';
    box.querySelectorAll('[data-r6-fazla]').forEach(el => { el.hidden = !open; });
    btn.setAttribute('aria-expanded', String(open));
    btn.querySelector('[data-r6-tumu-ac]').hidden = open;
    btn.querySelector('[data-r6-tumu-kapa]').hidden = !open;
    try { localStorage.setItem('r6-kanallar', open ? 'acik' : 'kapali'); } catch (error) { /* gizli pencere */ }
  });

  // ---- sağ sütun: ekrana sığıyorsa üst çubuğun altında durur; uzunsa sayfayla kayar, alt ucu görününce durur ----
  const rightColumn = document.querySelector('.sag');
  if (rightColumn) {
    const placeRightColumn = () => {
      const height = rightColumn.offsetHeight;
      if (!height) return; // telefonda gizli
      rightColumn.style.setProperty('--sag-ust', Math.min(60, window.innerHeight - height) + 'px');
    };
    placeRightColumn();
    window.addEventListener('resize', placeRightColumn);
    window.addEventListener('load', placeRightColumn);
    if ('ResizeObserver' in window) new ResizeObserver(placeRightColumn).observe(rightColumn);
  }

  // ---- yorumun "N yanıt" düğmesi: yanıtları kapar / açar ----
  document.addEventListener('click', event => {
    const btn = event.target.closest?.('[data-r6-yanitlar]');
    if (!btn) return;
    const box = document.getElementById(btn.dataset.r6Yanitlar);
    if (!box) return;
    event.preventDefault();
    const open = btn.getAttribute('aria-expanded') !== 'true';
    box.hidden = !open;
    btn.setAttribute('aria-expanded', String(open));
  });

  // ---- yorum alanı (dtf gibi): yazdıkça büyür; görsel, GIF ve @; yazı ya da ek olunca gönder düğmesi ----
  // Görseller sitenin kendi alanına (input#comment-images, images[], en çok 3, 2 MB) gider; seçilen GIF de oraya dosya olarak
  // eklenir. "N resim seçildi" yazısını sitenin kendi betiği (app.js) yazar.
  const commentForm = document.querySelector('[data-r6-yorum-formu]');
  if (commentForm) {
    const field = commentForm.querySelector('.yorum-alan');
    const text = commentForm.querySelector('#comment-body');
    const fileInput = commentForm.querySelector('#comment-images');
    const preview = commentForm.querySelector('[data-r6-yorum-ekler]');
    const gifButton = commentForm.querySelector('[data-r6-gif-ac]');
    const gifPanel = commentForm.querySelector('[data-r6-gif-panel]');
    const gifSearch = gifPanel?.querySelector('[data-r6-gif-ara]');
    const gifResults = gifPanel?.querySelector('[data-r6-gif-sonuc]');
    const MAX_FILES = 3;
    const MAX_BYTES = 2 * 1024 * 1024;
    let previewUrls = [];
    commentForm.classList.add('js');

    const grow = () => {
      text.style.height = 'auto';
      text.style.height = Math.min(text.scrollHeight, 320) + 'px';
    };
    const sync = () => {
      const files = fileInput?.files?.length || 0;
      field.classList.toggle('dolu', text.value.trim() !== '' || files > 0);
    };
    const setFiles = list => {
      const dt = new DataTransfer();
      list.slice(0, MAX_FILES).forEach(f => dt.items.add(f));
      fileInput.files = dt.files;
      fileInput.dispatchEvent(new Event('change', { bubbles: true }));
    };
    const renderPreview = () => {
      previewUrls.forEach(u => URL.revokeObjectURL(u));
      previewUrls = [];
      const files = [...(fileInput?.files || [])];
      preview.hidden = files.length === 0;
      preview.innerHTML = '';
      files.forEach((file, i) => {
        const url = URL.createObjectURL(file);
        previewUrls.push(url);
        const item = document.createElement('span');
        item.className = 'ek';
        item.innerHTML = `<img src="${url}" alt=""><button type="button" aria-label="Eki kaldır">×</button>`;
        item.querySelector('button').addEventListener('click', () => setFiles([...fileInput.files].filter((_, j) => j !== i)));
        preview.appendChild(item);
      });
      sync();
    };

    text.addEventListener('input', () => { grow(); sync(); });
    fileInput?.addEventListener('change', () => {
      if (fileInput.files.length > MAX_FILES) { setFiles([...fileInput.files]); return; }
      renderPreview();
    });
    grow();
    sync();

    // @: imlecin yerine "@" koyar; ardından kullanıcı adı yazılır (sitenin bahsetme bildirimi @kullanıcıadı'nı tanır)
    commentForm.querySelector('[data-r6-anma]')?.addEventListener('click', () => {
      const start = text.selectionStart ?? text.value.length;
      const before = text.value.slice(0, start);
      const insert = (before && !/\s$/.test(before) ? ' @' : '@');
      text.setRangeText(insert, start, text.selectionEnd ?? start, 'end');
      text.focus();
      grow();
      sync();
    });

    // GIF: mesajlardaki GIF aramasını kullanır; seçilen GIF'in 200 px genişliğindeki hali dosya olarak eklenir
    const closeGif = () => { if (gifPanel) gifPanel.hidden = true; gifButton?.setAttribute('aria-expanded', 'false'); };
    const fallbackToFile = message => {
      if (gifResults) gifResults.innerHTML = `<p class="bilgi">${escapeHtml(message)}</p>`;
      setTimeout(() => { closeGif(); fileInput?.click(); }, 1400);
    };
    gifButton?.addEventListener('click', () => {
      if (!gifPanel) return;
      const open = gifPanel.hidden;
      gifPanel.hidden = !open;
      gifButton.setAttribute('aria-expanded', String(open));
      if (open) gifSearch?.focus();
    });
    let gifTimer = null;
    let gifRequest = 0;
    gifSearch?.addEventListener('input', () => {
      clearTimeout(gifTimer);
      const q = gifSearch.value.trim();
      if (q.length < 2) { gifResults.innerHTML = '<p class="bilgi">GIF aramak için yazın.</p>'; return; }
      gifTimer = setTimeout(async () => {
        const id = ++gifRequest;
        gifResults.innerHTML = '<p class="bilgi">Aranıyor…</p>';
        try {
          const res = await fetch(`${gifPanel.dataset.ara}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
          if (id !== gifRequest) return;
          if (!res.ok) { fallbackToFile('GIF araması şu an kullanılamıyor; bilgisayarından bir GIF seçebilirsin.'); return; }
          const data = await res.json();
          const results = Array.isArray(data.results) ? data.results : [];
          if (!results.length) { gifResults.innerHTML = '<p class="bilgi">Sonuç yok.</p>'; return; }
          gifResults.innerHTML = results.map(r => `<button type="button" data-gif="${escapeHtml(r.url)}" data-onizleme="${escapeHtml(r.preview)}" aria-label="${escapeHtml(r.title || 'GIF')}"><img src="${escapeHtml(r.preview)}" alt="" loading="lazy"></button>`).join('');
        } catch (error) {
          if (id === gifRequest) fallbackToFile('GIF araması şu an kullanılamıyor; bilgisayarından bir GIF seçebilirsin.');
        }
      }, 350);
    });
    gifResults?.addEventListener('click', async event => {
      const choice = event.target.closest('[data-gif]');
      if (!choice) return;
      if ((fileInput.files?.length || 0) >= MAX_FILES) { gifResults.insertAdjacentHTML('afterbegin', '<p class="bilgi">En çok 3 ek eklenebilir.</p>'); return; }
      const original = choice.dataset.gif;
      const small = choice.dataset.onizleme;
      const candidates = [original.replace(/\/(giphy|100w|200w)\.gif/, '/200w.gif'), small].filter(Boolean);
      choice.classList.add('yukleniyor');
      for (const url of candidates) {
        try {
          const res = await fetch(url, { mode: 'cors' });
          if (!res.ok) continue;
          const blob = await res.blob();
          if (blob.size > MAX_BYTES) continue;
          const file = new File([blob], `gif-${Date.now()}.gif`, { type: 'image/gif' });
          setFiles([...fileInput.files, file]);
          closeGif();
          text.focus();
          return;
        } catch (error) { /* sıradaki */ }
      }
      choice.classList.remove('yukleniyor');
      fallbackToFile('Bu GIF eklenemedi; bilgisayarından bir GIF seçebilirsin.');
    });
    document.addEventListener('click', event => {
      if (gifPanel && !gifPanel.hidden && !event.target.closest?.('[data-r6-gif-panel], [data-r6-gif-ac]')) closeGif();
    });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') closeGif(); });
  }

  // ---- telefonda hesap sayfası (dtf gibi): alt menüdeki fotoğrafa dokununca tam ekran açılır, "Geri" ya da Esc kapatır ----
  const accountSheet = document.getElementById('r6HesapSayfa');
  if (accountSheet) {
    const sheetOpener = document.querySelector('[data-r6-hesap-ac]');
    const openSheet = () => {
      accountSheet.hidden = false;
      root.classList.add('hesap-acik');
      sheetOpener?.setAttribute('aria-expanded', 'true');
      accountSheet.querySelector('[data-r6-hesap-kapa]')?.focus({ preventScroll: true });
    };
    const closeSheet = () => {
      if (accountSheet.hidden) return;
      accountSheet.hidden = true;
      root.classList.remove('hesap-acik');
      sheetOpener?.setAttribute('aria-expanded', 'false');
    };
    document.addEventListener('click', event => {
      if (event.target.closest?.('[data-r6-hesap-ac]') && window.matchMedia('(max-width: 700px)').matches) {
        event.preventDefault();
        if (accountSheet.hidden) openSheet(); else closeSheet();
        return;
      }
      if (event.target.closest?.('[data-r6-hesap-kapa]')) { event.preventDefault(); closeSheet(); }
    });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') closeSheet(); });
    window.addEventListener('resize', () => { if (!window.matchMedia('(max-width: 700px)').matches) closeSheet(); });
  }

  // ---- yazı sayfasında yüzen hap (dtf gibi): yazı okunurken ekranın altında durur, yazının alt satırı görününce gizlenir ----
  // Yüzen düğme kullanıcının tepkisini, yoksa en çok verilen tepkiyi ve toplam sayıyı gösterir.
  // Paylaş kutusundaki "Favorilere ekle" alt satırdaki kaydet formunu gönderir; ikisi aynı durumu gösterir.
  const floatBar = document.querySelector('[data-r6-yuzen]');
  if (floatBar) {
    const article = floatBar.closest('article');
    const footer = article?.querySelector(':scope > .alt');
    const reactionBox = article?.querySelector(':scope > .tepkiler[data-r6-tepki]');
    const heart = floatBar.querySelector('.yz-hap > .yz-b');
    const LIKE = heart?.dataset.r6YuzenKalp || '❤️';
    const shareMenu = floatBar.querySelector('.yz-paylas > .menu-k');
    const icon = heart?.querySelector(':scope > i');
    const emptyIcon = icon?.innerHTML || '';
    const reactionList = () => {
      try {
        const list = JSON.parse(reactionBox?.dataset.r6Ozet || '[]');
        return Array.isArray(list) ? list : [];
      } catch { return []; }
    };
    const totalOf = () => reactionList().reduce((sum, r) => sum + (Number(r.count) || 0), 0);
    const topReaction = () => reactionList().reduce((top, r) => Number(r.count) > 0 && (!top || Number(r.count) > Number(top.count)) ? r : top, null)?.emoji || '';
    const writeCount = (el, value) => {
      el.querySelectorAll(':scope > .say-don').forEach(n => n.remove());
      [...el.childNodes].filter(n => n.nodeType === 3).forEach(n => n.remove());
      if (value) el.append(formatCount(value));
    };
    let shownTotal = totalOf(), shownReaction = null;
    const syncHeart = () => {
      if (!heart || !icon) return;
      const total = totalOf();
      const mine = reactionBox?.dataset.r6Benim || '';
      const token = mine || topReaction();
      if (token !== shownReaction) {
        icon.innerHTML = token ? reactionHtml(token) : emptyIcon;
        icon.classList.toggle('emo', Boolean(token));
        icon.style.fontSize = token ? '20px' : '';
        const image = icon.querySelector('img');
        if (image) { image.style.width = '22px'; image.style.height = '22px'; image.style.objectFit = 'contain'; }
        shownReaction = token;
      }
      heart.classList.toggle('secili', Boolean(mine));
      if (heart.matches('button')) {
        heart.setAttribute('aria-pressed', String(Boolean(mine)));
        const target = mine || (token && !lockedReaction(token) ? token : LIKE);
        heart.setAttribute('aria-label', (mine ? reactionLabel(mine) + ' tepkisini geri al' : reactionLabel(target) + ' tepkisi ver') + ', ' + total + ' tepki');
      } else {
        heart.setAttribute('aria-label', total + ' tepki, tepki vermek için giriş yap');
      }
      if (total === shownTotal) return;
      const rolling = heart.querySelector(':scope > .say-don');
      if (rolling) rolling.replaceWith(document.createTextNode(formatCount(shownTotal)));
      if (shownTotal && total && !reduceMotion()) rollCount(heart, shownTotal, total);
      else writeCount(heart, total);
      shownTotal = total;
    };
    if (heart && reactionBox) {
      syncHeart();
      new MutationObserver(syncHeart).observe(reactionBox, { attributes: true, attributeFilter: ['data-r6-ozet', 'data-r6-benim'] });
      if (heart.matches('button')) heart.addEventListener('click', event => {
        event.preventDefault();
        if (!reactionBox.querySelector('form') || reactionBox.dataset.r6Mesgul) return;
        closePicker();
        const mine = reactionBox.dataset.r6Benim || '';
        const top = topReaction();
        const token = mine || (top && !lockedReaction(top) ? top : LIKE);
        react(reactionBox, token, mine ? null : heart);
      });
    }

    const bookmarkForm = footer?.querySelector('form[data-r6-alan="bookmarked"]');
    const bookmarkItem = floatBar.querySelector('[data-r6-yuzen-kaydet]');
    if (bookmarkItem && bookmarkForm) {
      const syncBookmark = () => {
        const on = bookmarkForm.dataset.r6Durum === '1';
        bookmarkItem.setAttribute('aria-pressed', String(on));
        bookmarkItem.querySelector('svg')?.classList.toggle('kayitli', on);
        const label = bookmarkItem.querySelector('.yazi-t');
        if (label) label.textContent = on ? 'Favorilerden çıkar' : 'Favorilere ekle';
      };
      syncBookmark();
      new MutationObserver(syncBookmark).observe(bookmarkForm, { attributes: true, attributeFilter: ['data-r6-durum'] });
      bookmarkItem.addEventListener('click', event => {
        event.preventDefault();
        if (bookmarkForm.dataset.r6Mesgul) return;
        if (typeof bookmarkForm.requestSubmit === 'function') bookmarkForm.requestSubmit();
        else bookmarkForm.querySelector('[type="submit"]')?.click();
      });
    } else if (bookmarkItem) {
      bookmarkItem.hidden = true;
    }

    // paylaş kutusu düğmenin ortasına göre yukarı açılır; telefonda ekrandan taşarsa yana kayar
    document.addEventListener('click', event => {
      if (!shareMenu || shareMenu.hidden || !event.target.closest?.('.yz-paylas > [data-r6-ac]')) return;
      shareMenu.style.setProperty('--yz-kay', '0px');
      const box = shareMenu.getBoundingClientRect();
      const width = document.documentElement.clientWidth;
      const shift = box.right > width - 8 ? width - 8 - box.right : box.left < 8 ? 8 - box.left : 0;
      if (shift) shareMenu.style.setProperty('--yz-kay', `${Math.round(shift)}px`);
    });

    if (footer && 'IntersectionObserver' in window) {
      new IntersectionObserver(entries => {
        const entry = entries[entries.length - 1];
        const hide = entry.isIntersecting || entry.boundingClientRect.top < 0;
        floatBar.classList.toggle('gizli', hide);
        if (hide && shareMenu && !shareMenu.hidden) closeMenu(shareMenu);
      }).observe(footer);
    }
  }
})();

/* Shared statistics dialogs, including dynamically inserted cards. */
(() => {
  const openers = new WeakMap();
  document.addEventListener('click', event => {
    const opener = event.target.closest?.('[data-post-statistics-open]');
    if (opener) {
      const dialog = document.getElementById(opener.getAttribute('aria-controls'));
      if (!dialog || dialog.open || typeof dialog.showModal !== 'function') return;
      openers.set(dialog, opener);
      dialog.showModal();
      opener.setAttribute('aria-expanded','true');
      return;
    }
    const dialog = event.target.closest?.('.post-statistics-dialog');
    if (!dialog) return;
    if (event.target.closest('[data-post-statistics-close]')) dialog.close();
    else if (event.target === dialog) {
      const b = dialog.getBoundingClientRect();
      if (event.clientX < b.left || event.clientX > b.right || event.clientY < b.top || event.clientY > b.bottom) dialog.close();
    }
  });
  document.addEventListener('close', event => {
    const opener = openers.get(event.target);
    if (!opener) return;
    opener.setAttribute('aria-expanded','false');
    opener.focus({preventScroll:true});
    openers.delete(event.target);
  }, true);
})();

/* Read more inside feed cards, including cards added by infinite scrolling. */
(() => {
  const normalize = value => value.replace(/\s+/g, ' ').trim();
  document.addEventListener('click', async event => {
    const button = event.target.closest?.('[data-card-expand]');
    if (!button) return;
    event.preventDefault();
    const card = button.closest('article');
    const panel = card?.querySelector('[data-card-continuation]');
    const label = button.querySelector('[data-card-expand-label]');
    const error = card?.querySelector('[data-card-expand-error]');
    const excerpt = card?.querySelector(':scope > .ozet');
    if (!panel || !label || button.disabled) return;
    if (button.getAttribute('aria-expanded') === 'true') {
      const top = card.getBoundingClientRect().top;
      panel.hidden = true;
      if (excerpt) excerpt.hidden = false;
      button.setAttribute('aria-expanded', 'false');
      label.textContent = 'Devamını oku';
      if (top < 0) card.scrollIntoView({block:'start'});
      return;
    }
    if (error) error.hidden = true;
    if (!panel.dataset.loaded) {
      button.disabled = true;
      button.setAttribute('aria-busy', 'true');
      label.textContent = 'Yükleniyor…';
      let failure = 'İçerik şu anda yüklenemedi. Tekrar deneyebilir veya gönderiyi doğrudan açabilirsiniz.';
      try {
        const url = new URL(button.dataset.postUrl, location.href);
        if (url.origin !== location.origin) throw new Error('Invalid origin');
        const response = await fetch(url.href, {credentials:'same-origin', headers:{Accept:'text/html'}});
        if (!response.ok || new URL(response.url).origin !== location.origin) {
          if (response.status === 404 || response.status === 410) failure = 'Bu gönderi artık bulunamıyor veya erişime kapatılmış.';
          else if ([401, 403, 419].includes(response.status)) failure = 'Bu içeriğe erişmek için oturumunuzu veya erişim izinlerinizi kontrol edin.';
          else if (response.status === 429) failure = 'Çok sık istek gönderdiniz. Bir süre sonra tekrar deneyin.';
          else if (response.status >= 500) failure = 'Sunucuda geçici bir sorun oluştu. Daha sonra tekrar deneyin.';
          throw new Error('Unable to load article');
        }
        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        const body = doc.querySelector('.metin.editor.editorjs-content');
        if (!body) {
          failure = 'İçerik bu kartta açılamıyor. Gönderi başlığına tıklayarak sayfasını açabilirsiniz.';
          throw new Error('Article not found');
        }
        body.querySelectorAll('script,style,link,object,embed').forEach(el => el.remove());
        body.querySelectorAll('[id]').forEach(el => el.removeAttribute('id'));
        const first = body.firstElementChild;
        const preview = normalize(excerpt?.textContent || '');
        const full = normalize(first?.textContent || '');
        if (preview && first?.tagName === 'P') {
          if (full === preview) first.remove();
          else if (full.startsWith(preview.replace(/(?:…|\.\.\.)$/, '').trim())) panel.dataset.hideExcerpt = 'true';
        }
        panel.replaceChildren(document.importNode(body, true));
        panel.dataset.loaded = 'true';
      } catch {
        if (error) {
          error.textContent = navigator.onLine === false ? 'İnternet bağlantınız yok. Bağlantınızı kontrol edip tekrar deneyin.' : failure;
          error.hidden = false;
        }
        label.textContent = 'Devamını oku';
        return;
      } finally {
        button.disabled = false;
        button.removeAttribute('aria-busy');
      }
    }
    if (excerpt && panel.dataset.hideExcerpt === 'true') excerpt.hidden = true;
    panel.hidden = false;
    button.setAttribute('aria-expanded', 'true');
    label.textContent = 'Daha az göster';
  });
})();

/* Native horizontal galleries: arrow navigation and mouse drag, without swallowing ordinary image clicks.
   Yaylı kenar (2026-12-14): galerinin başında ya da sonunda çekmeye devam edince görseller lastik gibi esneyip
   bırakınca yerine sekerek döner (karelerin derinlik hareketi topluluk.js'te). */
(() => {
  let drag = null;
  let suppress = null;
  const still = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
  const maxLeft = g => Math.max(0, g.scrollWidth - g.clientWidth);
  const rubber = d => { const limit = 140; const a = Math.abs(d); return Math.sign(d) * (1 - 1 / (a * 0.55 / limit + 1)) * limit; };
  const stretch = (g, d) => {
    if (still()) return;
    g.style.transition = 'none';
    g.style.transform = d ? `translate3d(${rubber(d).toFixed(1)}px,0,0)` : '';
    g._stretched = Boolean(d);
  };
  const release = g => {
    if (!g._stretched) return;
    g._stretched = false;
    g.style.transition = 'transform .6s cubic-bezier(.18,1.45,.4,1)';
    g.style.transform = '';
    setTimeout(() => { if (!g._stretched) g.style.transition = ''; }, 650);
  };
  const bounce = (g, dir) => {
    if (still()) return;
    stretch(g, -dir * 70);
    requestAnimationFrame(() => requestAnimationFrame(() => release(g)));
  };
  /* Dokunmatik: kenarda dışarı çekince esner (iOS zaten kendisi esnettiği için orada kapalı) */
  const ios = /iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  document.addEventListener('touchstart', event => {
    if (ios || event.touches.length !== 1) return;
    const g = event.target.closest?.('[data-r6-gallery]');
    if (!g || g.querySelector('.sansur:not([hidden])')) return;
    const t = event.touches[0];
    const state = {x: t.clientX, y: t.clientY, edgeX: null, axis: null};
    const move = e => {
      const p = e.touches[0];
      const dx = p.clientX - state.x, dy = p.clientY - state.y;
      if (!state.axis && Math.hypot(dx, dy) > 6) state.axis = Math.abs(dx) > Math.abs(dy) ? 'x' : 'y';
      if (state.axis !== 'x') return;
      const atStart = g.scrollLeft <= 1, atEnd = g.scrollLeft >= maxLeft(g) - 1;
      const pullingRight = p.clientX > (state.lastX ?? state.x), pullingLeft = p.clientX < (state.lastX ?? state.x);
      state.lastX = p.clientX;
      if ((atStart && (pullingRight || g._stretched)) || (atEnd && (pullingLeft || g._stretched))) {
        if (state.edgeX === null) state.edgeX = p.clientX;
        const over = p.clientX - state.edgeX;
        if ((atStart && over > 0) || (atEnd && over < 0)) { e.preventDefault(); stretch(g, over); return; }
        state.edgeX = null; stretch(g, 0);
      }
    };
    const end = () => { g.removeEventListener('touchmove', move); g.removeEventListener('touchend', end); g.removeEventListener('touchcancel', end); release(g); };
    g.addEventListener('touchmove', move, {passive: false});
    g.addEventListener('touchend', end);
    g.addEventListener('touchcancel', end);
  }, {passive: true});
  const shellOf = gallery => gallery.closest('[data-r6-gallery-shell]');
  const update = gallery => {
    const shell = shellOf(gallery);
    if (!shell) return;
    const prev = shell.querySelector('[data-r6-gallery-step="-1"]');
    const next = shell.querySelector('[data-r6-gallery-step="1"]');
    if (prev) prev.disabled = gallery.scrollLeft <= 2;
    if (next) next.disabled = gallery.scrollLeft >= gallery.scrollWidth - gallery.clientWidth - 2;
  };
  document.addEventListener('scroll', event => {
    if (event.target.matches?.('[data-r6-gallery]')) {
      update(event.target);
      // Sayaç yalnız kaydırırken görünür, durunca kaybolur.
      const g = event.target;
      g.classList.add('is-scrolling');
      clearTimeout(g._sayacTimer);
      g._sayacTimer = setTimeout(() => g.classList.remove('is-scrolling'), 1200);
    }
  }, true);
  document.addEventListener('click', event => {
    const arrow = event.target.closest?.('[data-r6-gallery-step]');
    if (!arrow) return;
    const gallery = arrow.closest('[data-r6-gallery-shell]')?.querySelector('[data-r6-gallery]');
    if (!gallery) return;
    const slides = [...gallery.querySelectorAll(':scope > .medya')];
    const step = slides.length > 1 ? slides[1].offsetLeft - slides[0].offsetLeft : gallery.clientWidth;
    const dir = Number(arrow.dataset.r6GalleryStep);
    if ((dir < 0 && gallery.scrollLeft <= 1) || (dir > 0 && gallery.scrollLeft >= maxLeft(gallery) - 1)) { bounce(gallery, dir); return; }
    gallery.scrollBy({left: Number(arrow.dataset.r6GalleryStep) * step, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'});
  });
  document.addEventListener('dragstart', event => {
    if (event.target.closest?.('[data-r6-gallery]')) event.preventDefault();
  }, true);
  window.addEventListener('pointerdown', event => {
    if (event.pointerType !== 'mouse' || event.button !== 0 || !event.isPrimary) return;
    suppress = null;
    const gallery = event.target.closest?.('[data-r6-gallery]');
    if (!gallery || event.target.closest('.sansur,button') || gallery.querySelector('.sansur:not([hidden])')) return;
    drag = {gallery, id:event.pointerId, x:event.clientX, left:gallery.scrollLeft, moved:false};
  }, true);
  window.addEventListener('pointermove', event => {
    if (!drag || drag.id !== event.pointerId) return;
    if (!(event.buttons & 1)) { finish(event); return; }
    const dx = event.clientX - drag.x;
    if (!drag.moved && Math.abs(dx) < 6) return;
    if (!drag.moved) {
      drag.moved = true;
      drag.gallery.classList.add('r6-gallery-dragging');
      try { drag.gallery.setPointerCapture(event.pointerId); } catch {}
    }
    event.preventDefault();
    const target = drag.left - dx;
    const max = maxLeft(drag.gallery);
    if (target < 0) { drag.gallery.scrollLeft = 0; stretch(drag.gallery, -target); }
    else if (target > max) { drag.gallery.scrollLeft = max; stretch(drag.gallery, max - target); }
    else { if (drag.gallery._stretched) stretch(drag.gallery, 0); drag.gallery.scrollLeft = target; }
  }, {capture:true, passive:false});
  function finish(event) {
    if (!drag || drag.id !== event.pointerId) return;
    const {gallery, moved, id} = drag;
    drag = null;
    gallery.classList.remove('r6-gallery-dragging');
    release(gallery);
    if (gallery.hasPointerCapture(id)) gallery.releasePointerCapture(id);
    if (moved) {
      suppress = gallery;
      setTimeout(() => { if (suppress === gallery) suppress = null; }, 350);
      update(gallery);
    }
  }
  window.addEventListener('pointerup', finish, true);
  window.addEventListener('pointercancel', finish, true);
  document.addEventListener('lostpointercapture', finish);
  document.addEventListener('click', event => {
    if (suppress && suppress.contains(event.target)) {
      event.preventDefault();
      event.stopImmediatePropagation();
      suppress = null;
    }
  }, true);
  const sync = () => document.querySelectorAll('[data-r6-gallery]').forEach(update);
  window.addEventListener('resize', sync);
  window.addEventListener('load', sync);
  sync();
})();

/* Channel notification controls in feed cards. */
document.addEventListener('click', async event => {
  const bell = event.target.closest?.('[data-card-sub-bell]');
  if (!bell || bell.disabled || bell.classList.contains('profile-sub-bell')) return;
  const form = bell.closest('[data-card-subscription]')?.querySelector('form');
  if (!form || form.dataset.r6Durum !== '1' || form.dataset.r6Mesgul) return;
  const enabled = bell.getAttribute('aria-pressed') !== 'true';
  bell.disabled = true;
  try {
    const response = await fetch(form.action, {method:'POST', credentials:'same-origin', headers:{
      'Accept':'application/json','Content-Type':'application/json',
      'X-CSRF-TOKEN':form.querySelector('[name="_token"]').value
    }, body:JSON.stringify({notifications:enabled})});
    if (!response.ok) throw new Error('Notification preference failed');
    const data = await response.json();
    if (typeof data.notifications !== 'boolean') throw new Error('Invalid response');
    document.querySelectorAll('[data-card-subscription]').forEach(group => {
      if (group.querySelector('form')?.action !== form.action) return;
      const b = group.querySelector('[data-card-sub-bell]');
      if (!b) return;
      b.setAttribute('aria-pressed', String(data.notifications));
      b.setAttribute('aria-label', (form.dataset.r6Alan === 'following' ? 'Yazar' : 'Kanal') + (data.notifications ? ' bildirimlerini kapat' : ' bildirimlerini aç'));
      if (b.classList.contains('profile-sub-bell')) {
        b.classList.remove('is-ringing');
        if (b === bell && enabled && data.notifications) {
          const icon = b.querySelector('.profile-bell-on');
          if (icon) {
            void icon.getBoundingClientRect();
            b.classList.add('is-ringing');
          }
        }
      }
    });
  } catch {
    bell.setAttribute('title','Bildirim tercihi kaydedilemedi. Tekrar deneyin.');
  } finally {bell.disabled = false;}
});

/* Close feed subscription menus on outside interaction and Escape. */
(() => {
  const close = (except = null) => document.querySelectorAll('.r6-card-sub-menu[open]').forEach(menu => {
    if (menu !== except) menu.open = false;
  });
  document.addEventListener('click', event => {
    const current = event.target.closest?.('.r6-card-sub-menu');
    close(current || null);
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    const active = document.querySelector('.r6-card-sub-menu[open]');
    if (!active) return;
    close();
    active.querySelector('summary')?.focus({preventScroll:true});
  });
})();

/* Feed card action dialogs, delegated for dynamically loaded posts. */
(() => {
  document.addEventListener('click', async event => {
    const unsub = event.target.closest?.('[data-card-unsubscribe]');
    if (unsub) {
      const group = unsub.closest('[data-card-subscription]') || unsub.closest('.yazar')?.querySelector('[data-card-subscription]');
      const menu = unsub.closest('details, [data-post-actions-menu]');
      if (menu?.matches('details')) menu.open = false;
      else if (menu) {
        const list = menu.querySelector('[data-post-actions-list]');
        if (list) list.hidden = true;
        menu.querySelector('[data-post-actions-toggle]')?.setAttribute('aria-expanded','false');
      }
      group?.querySelector('form')?.requestSubmit();
      return;
    }
    const trigger = event.target.closest?.('[data-card-dialog]');
    if (!trigger) return;
    const kind = trigger.dataset.cardDialog;
    const menu = trigger.closest('details, [data-post-actions-menu]');
    const template = menu?.querySelector('template[data-card-dialog-template="'+kind+'"]');
    if (!template) return;
    if (menu.matches('details')) menu.open = false;
    else {
      const list = menu.querySelector('[data-post-actions-list]');
      if (list) list.hidden = true;
      menu.querySelector('[data-post-actions-toggle]')?.setAttribute('aria-expanded','false');
    }
    const dialog = document.createElement('dialog');
    dialog.className = 'r6-card-action-dialog';
    dialog.setAttribute('aria-label', {hide:'Gizle',report:'Şikâyet et',reactions:'Tepki verenler'}[kind]);
    const header = document.createElement('header');
    const title = document.createElement('strong');
    title.textContent = dialog.getAttribute('aria-label');
    const close = document.createElement('button');
    close.type = 'button'; close.textContent = '×'; close.setAttribute('aria-label','Kapat');
    close.addEventListener('click',()=>dialog.close());
    header.append(title,close);
    const body = document.createElement('div'); body.className = 'r6-card-action-body';
    body.append(template.content.cloneNode(true));
    dialog.append(header,body); document.body.append(dialog);
    dialog.addEventListener('close',()=>{dialog.remove();menu.querySelector('summary, [data-post-actions-toggle]')?.focus({preventScroll:true});},{once:true});
    dialog.addEventListener('click', e=>{if(e.target===dialog)dialog.close();});
    dialog.showModal();
    const list = body.querySelector('[data-card-reaction-list]');
    if (!list) return;
    let page = 1;
    const load = async () => {
      try {
        const url = new URL(list.dataset.url,location.href);
        url.searchParams.set('all','1'); url.searchParams.set('page',String(page));
        const res = await fetch(url,{credentials:'same-origin',headers:{Accept:'application/json'}});
        if (!res.ok) throw Error();
        const data = await res.json();
        if (!dialog.open) return;
        list.querySelector('[data-load-more]')?.remove();
        if(page===1){list.replaceChildren();const count=document.createElement('p');count.className='r6-card-reaction-count';count.textContent=data.total+' kişi tepki verdi';list.append(count);}
        for(const user of data.users||[]){
          const link=document.createElement('a');link.className='r6-card-reaction-user';link.href=user.url;
          const img=document.createElement('img');img.src=user.avatar;img.alt='';img.loading='lazy';
          if(Array.isArray(user.frame)){img.setAttribute('data-r6-cerceve','');img.style.setProperty('--c1',user.frame[0]);img.style.setProperty('--c2',user.frame[1]);img.style.setProperty('--cs','28px');}
          const name=document.createElement('span');name.textContent=user.name;link.append(img,name);list.append(link);
        }
        if(data.more){const more=document.createElement('button');more.type='button';more.dataset.loadMore='';more.textContent='Daha fazla göster';more.onclick=()=>{more.disabled=true;page++;load();};list.append(more);}
      }catch{const message=document.createElement('p');message.textContent='Tepkiler yüklenemedi.';list.replaceChildren(message);}
    };
    load();
  });
})();


/* PRO article summaries. Native modal, including dynamically loaded cards. */
(() => {
  const sessions = new WeakMap();
  document.addEventListener('click', async event => {
    const button = event.target.closest?.('[data-post-summary]');
    if (!button || document.querySelector('.r6-summary-card[open]')) return;
    const panel = document.createElement('dialog');
    panel.className = 'r6-summary-card';
    panel.dataset.audioLayout = 'top-v2';
    panel.setAttribute('aria-label', 'Gönderi özeti');
    const heading = document.createElement('header');
    heading.className = 'r6-summary-head';
    const title = document.createElement('h2');
    title.className = 'r6-summary-title';
    title.innerHTML = '<svg width="21" height="21" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 3L7.5 7.5L12 9L7.5 10.5L6 15L4.5 10.5L0 9L4.5 7.5Z"/><path d="M13 4H23V6H13ZM13 10H23V12H13ZM7 17H23V19H7Z"/><path d="M1 17H4V19H1Z"/></svg><span>Kısaca</span>';
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'hap r6-summary-close';
    close.setAttribute('aria-label', 'Özeti kapat');
    close.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>';
    close.addEventListener('click', () => panel.close());
    heading.append(title, close);
    const content = document.createElement('div');
    content.className = 'r6-summary-content';
    content.setAttribute('aria-live', 'polite');
    const footer = document.createElement('footer');
    footer.className = 'r6-summary-note';
    footer.textContent = 'Yapay zekâ ile oluşturuldu. Hatalar içerebilir.';
    footer.hidden = true;
    const audioSlot = document.createElement('div');
    audioSlot.className = 'r6-summary-audio-slot';
    audioSlot.hidden = true;
    audioSlot.style.flex = '0 0 auto';
    content.style.flex = '1 1 auto';
    content.style.minHeight = '0';
    panel.append(heading, audioSlot, content, footer);
    document.body.append(panel);
    const scrollY = window.scrollY;
    const previous = {position:document.body.style.position, top:document.body.style.top, width:document.body.style.width, overflow:document.body.style.overflow};
    panel.addEventListener('close', () => {
      Object.assign(document.body.style, previous);
      window.scrollTo({top:scrollY,behavior:'instant'});
      button.setAttribute('aria-expanded','false');
      panel.remove();
      button.focus({preventScroll:true});
    }, {once:true});
    panel.addEventListener('click', event => {
      if (event.target !== panel) return;
      const r = panel.getBoundingClientRect();
      if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) panel.close();
    });
    panel.showModal();
    Object.assign(document.body.style,{position:'fixed',top:'-'+scrollY+'px',width:'100%',overflow:'hidden'});
    button.setAttribute('aria-expanded','true');
    const loading = document.createElement('div');
    loading.className = 'r6-summary-loading';
    loading.textContent = 'Özet hazırlanıyor…';
    content.replaceChildren(loading);
    panel.setAttribute('aria-busy','true');
    let session = sessions.get(button);
    if (!session) {
      session = (async () => {
      const response = await fetch(button.dataset.postSummary, {
        method:'POST', credentials:'same-origin',
        headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content || ''}
      });
      if (!response.ok) {
        const failure = await response.json().catch(() => ({}));
        const reasons = {
          ollama_auth: 'Özetleme servisi yetkilendirilemedi. Lütfen site yönetimine bildirin.',
          ollama_rate_limit: 'Özetleme servisi kullanım sınırına ulaştı. Daha sonra tekrar deneyin.',
          ollama_config: 'Özetleme bağlantısı yapılandırılmamış.',
          ollama_unreachable: 'Özetleme sunucusuna bağlanılamadı.',
          ollama_no_model: 'Özetleme modeli bulunamadı.',
          ollama_failed: 'Yapay zekâ sunucusu isteği tamamlayamadı.',
          ollama_empty: 'Yapay zekâ boş bir yanıt verdi.',
          ollama_timeout: 'Özetleme sunucusu zamanında yanıt vermedi.'
        };
        const statuses = {401:'Oturumunuz sona ermiş. Yeniden giriş yapın.',403:'Bu özellik PRO üyelerine özeldir.',419:'Oturum yenilenmeli. Sayfayı yenileyin.',422:'Bu gönderi özetleme için yeterince uzun değil.',429:'Lütfen kısa bir süre sonra yeniden deneyin.'};
        throw new Error(reasons[failure.code] || statuses[response.status] || 'Özet hazırlanamadı. Tekrar deneyebilirsiniz.');
      }
      const data = await response.json();
      if (typeof data.summary !== 'string' || !data.summary.trim()) throw new Error('Empty summary');
        return data;
      })();
      sessions.set(button,session);
      session.catch(() => { if (sessions.get(button) === session) sessions.delete(button); });
    }
    try {
      const data = await session;
      if (!panel.open) return;
      const body = document.createElement('div');
      body.className = 'r6-summary-body';
      const lines = data.summary.split(/\n+/).map(line => line.trim()).filter(Boolean);
      let list = null;
      for (const line of lines) {
        if (/^(?:[-•*]\s+|\d+[.)]\s+)/u.test(line)) {
          if (!list) {
            list = document.createElement('ul');
            body.append(list);
          }
          const item = document.createElement('li');
          item.textContent = line.replace(/^(?:[-•*]\s+|\d+[.)]\s+)/u, '');
          list.append(item);
        } else {
          list = null;
          const paragraph = document.createElement('p');
          paragraph.textContent = line;
          body.append(paragraph);
        }
      }
      content.replaceChildren(body);
      footer.hidden = false;
      const audio = document.createElement('div');
      audio.className = 'r6-premium-reader';
      audio.style.cssText = 'display:grid;grid-template-columns:minmax(0,1fr);align-items:center;gap:6px;margin:0 23px 12px;padding:12px;box-sizing:border-box;flex-shrink:0;min-width:0;border:1px solid var(--line,#e5e5e5);border-radius:16px;background:var(--card,#fff);color:var(--ink,#171717)';
      if (!document.getElementById('r6-premium-reader-style')) {
        const style = document.createElement('style');
        style.id = 'r6-premium-reader-style';
        style.textContent = `
          .r6-premium-reader{position:relative}
          .r6-reader-picker-trigger{display:grid;place-items:center;width:34px;height:34px;flex:none;padding:0;border:0;border-radius:50%;background:var(--chip,#f2f2f2);color:var(--ink,#171717);cursor:pointer}
          .r6-reader-picker-trigger[aria-expanded="true"]{background:color-mix(in srgb,var(--accent,#0b5dd7) 13%,var(--card,#fff));color:var(--accent,#0b5dd7)}
          .r6-reader-picker-trigger:focus-visible,.r6-reader-picker-item:focus-visible{outline:2px solid var(--accent,#0b5dd7);outline-offset:2px}
          .r6-reader-picker{position:absolute;top:50px;z-index:8;width:min(224px,calc(100% - 16px));max-height:220px;overflow:auto;overscroll-behavior:contain;box-sizing:border-box;padding:7px;background:var(--card,#fff);color:var(--ink,#171717);border:1px solid var(--line,#e5e5e5);border-radius:12px;box-shadow:0 5px 18px #00000017,0 1px 4px #0000000a;line-height:1.25}
          .r6-reader-picker[hidden]{display:none!important}
          .r6-reader-picker-heading{padding:6px 9px 7px;font-size:11px;font-weight:600;color:var(--muted,#595959);border-bottom:1px solid var(--line,#e5e5e5);margin:0 2px 4px}
          .r6-reader-picker .r6-reader-picker-item{display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%;min-height:34px;padding:7px 9px;margin:0;border:0;border-radius:7px;background:transparent;color:var(--ink,#171717);font:inherit;font-size:12px;font-weight:500;text-align:left;cursor:pointer;box-shadow:none}
          .r6-reader-picker .r6-reader-picker-item + .r6-reader-picker-item{margin-top:6px}
          .r6-reader-picker-item span:first-child{min-width:0;overflow-wrap:anywhere}
          .r6-reader-picker .r6-reader-picker-item:hover{background:var(--chip,#f2f2f2)}
          .r6-reader-picker .r6-reader-picker-item[aria-pressed="true"]{background:color-mix(in srgb,var(--accent,#0b5dd7) 8%,var(--card,#fff));color:var(--accent,#0b5dd7);font-weight:600}
          .r6-reader-picker-check{flex:0 0 15px;display:grid;place-items:center}.r6-reader-picker-check svg{width:14px;height:14px}
          .r6-reader-controls{display:flex;align-items:center;justify-content:flex-start;gap:7px;min-width:0}
          .r6-reader-controls > button,.r6-reader-controls > .r6-reader-option{display:inline-flex;align-items:center;justify-content:center;flex:0 0 34px;width:34px;height:34px;min-width:34px;min-height:34px;box-sizing:border-box;padding:0;line-height:1}
          .r6-reader-controls > button[hidden]{display:none!important}
          .r6-reader-controls svg{display:block;width:18px;height:18px;flex-shrink:0}
          .r6-reader-controls .r6-reader-title{flex:0 1 auto;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-right:5px}
          @media(max-width:360px){.r6-reader-controls{gap:5px}.r6-reader-controls .r6-reader-title{font-size:12px!important;margin-right:0}}
          .r6-reader-seek{position:relative;min-width:0;height:37px;isolation:isolate;color:var(--accent,#0b5dd7)}
          .r6-reader-track{position:absolute;left:8px;right:8px;top:50%;height:2px;border-radius:3px;background:color-mix(in srgb,var(--ink,#171717) 22%,transparent);pointer-events:none}
          .r6-reader-fill{position:absolute;left:0;top:0;width:var(--read-progress,0%);height:2px;background:linear-gradient(90deg,color-mix(in srgb,currentColor 60%,white),currentColor 75%,color-mix(in srgb,currentColor 68%,white));border-radius:3px}
          .r6-reader-liquid{position:absolute;left:8px;right:8px;top:0;height:100%;width:calc(100% - 16px);pointer-events:none;overflow:visible}
          .r6-reader-liquid .r6-wave-primary{stop-color:var(--accent,#0b5dd7)}
          .r6-reader-liquid .r6-wave-cool{stop-color:color-mix(in oklch,var(--accent,#0b5dd7) 48%,#426cff)}
          .r6-reader-liquid .r6-wave-warm{stop-color:color-mix(in oklch,var(--accent,#0b5dd7) 42%,#ff408e)}
          .r6-reader-liquid .r6-wave-light{stop-color:color-mix(in srgb,var(--accent,#0b5dd7) 18%,white)}
          .r6-reader-seek input{position:absolute;inset:0;width:100%;height:37px;margin:0;padding:0;border:0;appearance:none;-webkit-appearance:none;background:transparent;cursor:pointer;z-index:2}
          .r6-reader-seek input::-webkit-slider-runnable-track{height:2px;background:transparent}
          .r6-reader-seek input::-webkit-slider-thumb{appearance:none;-webkit-appearance:none;width:16px;height:16px;box-sizing:border-box;border:2px solid white;border-radius:50%;background:var(--accent,#0b5dd7);box-shadow:0 0 0 1px color-mix(in srgb,var(--accent,#0b5dd7) 65%,transparent),0 0 8px color-mix(in srgb,var(--accent,#0b5dd7) 65%,transparent);margin-top:-7px}
          .r6-reader-seek input::-moz-range-track{height:2px;background:transparent}
          .r6-reader-seek input::-moz-range-thumb{width:12px;height:12px;border:2px solid white;border-radius:50%;background:var(--accent,#0b5dd7);box-shadow:0 0 0 1px var(--accent,#0b5dd7),0 0 8px color-mix(in srgb,var(--accent,#0b5dd7) 65%,transparent)}
          .r6-reader-seek input:focus-visible{outline:2px solid var(--accent,#0b5dd7);outline-offset:2px;border-radius:6px}
          @media(max-width:480px){.r6-premium-reader{margin-left:12px!important;margin-right:12px!important;padding:10px!important;gap:6px!important}}
        `;
        document.head.append(style);
      }
      const seek = document.createElement('div');
      seek.className = 'r6-reader-seek';
      const waveId = 'r6-liquid-'+Math.random().toString(36).slice(2);
      seek.innerHTML = '<div class="r6-reader-track" aria-hidden="true"><div class="r6-reader-fill"></div></div><svg class="r6-reader-liquid" aria-hidden="true" focusable="false" viewBox="0 0 300 37" preserveAspectRatio="none"><defs><linearGradient id="'+waveId+'-a" x1="0%" y1="0%" x2="100%" y2="85%"><stop offset="0" class="r6-wave-light"/><stop offset=".3" class="r6-wave-cool"/><stop offset=".66" class="r6-wave-primary"/><stop offset="1" class="r6-wave-light"/></linearGradient><linearGradient id="'+waveId+'-b" x1="0%" y1="20%" x2="100%" y2="75%"><stop offset="0" class="r6-wave-primary"/><stop offset=".38" class="r6-wave-warm"/><stop offset=".72" class="r6-wave-cool"/><stop offset="1" class="r6-wave-light"/></linearGradient><linearGradient id="'+waveId+'-c" x1="0%" y1="0%" x2="0%" y2="100%"><stop offset="0" class="r6-wave-primary" stop-opacity=".85"/><stop offset=".72" class="r6-wave-light" stop-opacity=".9"/><stop offset="1" class="r6-wave-light"/></linearGradient></defs><path fill="url(#'+waveId+'-a)" opacity=".9"/><path fill="url(#'+waveId+'-b)" opacity=".87"/><path fill="url(#'+waveId+'-c)" opacity=".92"/><path fill="none" stroke="currentColor" stroke-opacity=".18" stroke-width="3" stroke-linecap="round"/><path fill="none" stroke="url(#'+waveId+'-a)" stroke-width="1.8" stroke-linecap="round"/></svg><input type="range" min="0" max="100" step="1" value="0" aria-label="Okuma konumu" disabled>';
      // Native-style area waves: independent crests taper smoothly into a single baseline.
      // Visual inspiration: Samsung One UI 9 media seekbar; no Samsung code or assets.
      const liquid = seek.querySelector('svg');
      const liquidPaths = [...liquid.querySelectorAll('path')];
      const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
      let liquidProgress=0, liquidPhase=0, liquidFrame=0, liquidLast=0;
      const smooth = v => { const n=Math.max(0,Math.min(1,v)); return n*n*(3-2*n); };
      const drawLiquid = () => {
        const width = Math.max(1,seek.clientWidth-16), base=18.5, finish=width*liquidProgress;
        liquid.setAttribute('viewBox','0 0 '+width+' 37');
        if(finish<1){liquidPaths.forEach(p=>p.removeAttribute('d'));return;}
        const wave = (layer,peak,period,shift) => {
          const points=[], count=Math.max(2,Math.ceil(finish/4));
          for(let k=0;k<=count;k++){
            const x=finish*k/count;
            const gate=smooth(x/Math.min(42,finish*.3))*smooth((finish-x)/Math.min(36,finish*.3));
            const p=x/period*2*Math.PI-liquidPhase*(.65+layer*.21)+shift;
            const crest=Math.pow(Math.max(0,.53+.47*Math.sin(p+.22*Math.sin(x*.026+liquidPhase*.4))),2.5);
            const y=base-peak*gate*crest;
            points.push([x,y]);
          }
          let d='M0 '+base;
          for(let k=1;k<points.length-1;k++){const [x,y]=points[k],next=points[k+1];d+=' Q'+x.toFixed(2)+' '+y.toFixed(2)+' '+((x+next[0])/2).toFixed(2)+' '+((y+next[1])/2).toFixed(2);}
          d+=' Q'+finish.toFixed(2)+' '+base+' '+finish.toFixed(2)+' '+base+' L0 '+base+' Z';
          return d;
        };
        liquidPaths[0].setAttribute('d',wave(0,15,132,1.1));
        liquidPaths[1].setAttribute('d',wave(1,13,108,3.0));
        liquidPaths[2].setAttribute('d',wave(2,6.5,87,.2));
        const line='M0 '+base+' H'+finish.toFixed(2);
        liquidPaths[3].setAttribute('d',line);liquidPaths[4].setAttribute('d',line);
      };
      const stopLiquid = () => {if(liquidFrame)cancelAnimationFrame(liquidFrame);liquidFrame=0;liquidLast=0;};
      const animateLiquid = now => {
        liquidFrame=0;
        if(!audio.isConnected||!panel.open||audio.dataset.playing!=='true'||motionPreference.matches){liquidLast=0;return;}
        if(!liquidLast||now-liquidLast>=32){
          const dt=liquidLast?Math.min(80,now-liquidLast):0;
          liquidPhase+=dt*.003;liquidLast=now;drawLiquid();
        }
        liquidFrame=requestAnimationFrame(animateLiquid);
      };
      const startLiquid=()=>{if(!liquidFrame&&!motionPreference.matches)liquidFrame=requestAnimationFrame(animateLiquid);};
      const resizeLiquid=typeof ResizeObserver==='function'?new ResizeObserver(drawLiquid):null;
      resizeLiquid?.observe(seek);
      const handleLiquidMotion=()=>{if(motionPreference.matches){stopLiquid();drawLiquid();}else if(audio.dataset.playing==='true')startLiquid();};
      motionPreference.addEventListener?.('change',handleLiquidMotion);
      panel.addEventListener('close',()=>{stopLiquid();resizeLiquid?.disconnect();motionPreference.removeEventListener?.('change',handleLiquidMotion);},{once:true});
      const seekInput = seek.querySelector('input');
      const readerTitle = document.createElement('div');
      readerTitle.className = 'r6-reader-title';
      readerTitle.style.cssText = 'font-size:13px;font-weight:600';
      readerTitle.textContent = 'Sesli dinle';
      const play = document.createElement('button');
      play.type = 'button'; play.className = 'hap';
      play.style.cssText = 'display:inline-flex;align-items:center;justify-content:center;flex:0 0 34px;width:34px;height:34px;min-height:34px;box-sizing:border-box;border:0;border-radius:50%;padding:0;background:var(--accent,#0b5dd7);color:white;font-size:20px;cursor:pointer';
      const playIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24" aria-hidden="true"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M19.266 13.516a1.917 1.917 0 0 0 0-3.032A35.8 35.8 0 0 0 9.35 5.068l-.653-.232c-1.248-.443-2.567.401-2.736 1.69a42.5 42.5 0 0 0 0 10.948c.17 1.289 1.488 2.133 2.736 1.69l.653-.232a35.8 35.8 0 0 0 9.916-5.416"/></svg>';
      const pauseIcon = '<svg width="1em" height="1em" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1.5"/><rect x="14" y="5" width="4" height="14" rx="1.5"/></svg>';
      play.innerHTML = playIcon;
      play.setAttribute('aria-label','Sesli dinle');
      play.title = 'Sesli dinle';
      const setPlayIcon = playing => { play.querySelector('svg').outerHTML = playing ? pauseIcon : playIcon; };
      const setPlayLabel = text => { play.setAttribute('aria-label',text); play.title = text; };
      const rate = document.createElement('select');
      rate.setAttribute('aria-label','Okuma hızı');
      const voice = document.createElement('select');
      voice.setAttribute('aria-label','Türkçe ses');
      for (const control of [rate,voice]) control.style.cssText = 'border:0;border-radius:20px;background:rgba(128,128,128,.12);color:inherit;font:inherit;font-size:13px;padding:8px 10px;max-width:145px;min-width:0;cursor:pointer';
      for (const speed of [.75,1,1.25,1.5,2]) rate.add(new Option(speed+'x',String(speed),false,speed===1));

      const status = document.createElement('span');
      status.setAttribute('role','status'); status.style.cssText = 'font-size:12px;opacity:.7;width:100%';
      const closeReaderMenus = (except) => {
        audio.querySelectorAll('.r6-reader-picker').forEach(menu => {
          if(menu!==except){menu.hidden=true;menu.previousElementSibling?.setAttribute('aria-expanded','false');}
        });
      };
      const wrapSelect = (control, icon) => {
        const wrap = document.createElement('div');
        wrap.className = 'r6-reader-option';
        const trigger = document.createElement('button');
        trigger.type='button';
        trigger.className='r6-reader-picker-trigger';
        trigger.innerHTML=icon;
        trigger.setAttribute('aria-expanded','false');
        trigger.setAttribute('aria-haspopup','dialog');
        const menu=document.createElement('div');
        menu.className='r6-reader-picker';
        menu.id='r6-picker-'+Math.random().toString(36).slice(2);
        menu.hidden=true;
        menu.setAttribute('role','dialog');
        menu.setAttribute('aria-label',control.getAttribute('aria-label'));
        trigger.setAttribute('aria-controls',menu.id);
        control.hidden=true;
        control.tabIndex=-1;
        const syncTitle=()=>{
          const name=control.getAttribute('aria-label')+': '+(control.selectedOptions[0]?.textContent||'');
          trigger.title=name;trigger.setAttribute('aria-label',name);trigger.disabled=control.disabled;
        };
        const renderMenu=()=>{
          menu.replaceChildren();
          const heading=document.createElement('div');
          heading.className='r6-reader-picker-heading';heading.textContent=control.getAttribute('aria-label');menu.append(heading);
          for(const option of control.options){
            const item=document.createElement('button');item.type='button';item.className='r6-reader-picker-item';
            item.setAttribute('aria-pressed',String(option.selected));item.disabled=option.disabled;
            const name=document.createElement('span');name.textContent=option.textContent;
            const check=document.createElement('span');check.className='r6-reader-picker-check';if(option.selected)check.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>';
            check.setAttribute('aria-hidden','true');item.append(name,check);
            item.addEventListener('click',()=>{control.value=option.value;control.dispatchEvent(new Event('change',{bubbles:true}));closeReaderMenus();trigger.focus();});
            menu.append(item);
          }
        };
        trigger.addEventListener('click',()=>{
          if(control.disabled)return;
          if(!menu.hidden){closeReaderMenus();return;}
          closeReaderMenus(menu);renderMenu();menu.hidden=false;trigger.setAttribute('aria-expanded','true');
          // Keep the popup within the player/dialog, even on narrow screens.
          const bounds=audio.getBoundingClientRect(), anchor=wrap.getBoundingClientRect();
          menu.style.left=Math.max(0,Math.min(anchor.left-bounds.left-8,bounds.width-16-menu.offsetWidth))+'px';
          menu.querySelector('[aria-pressed="true"]')?.focus();
        });
        menu.addEventListener('keydown',e=>{
          if(e.key==='Escape'){e.preventDefault();e.stopPropagation();closeReaderMenus();trigger.focus();}
          if(e.key==='ArrowDown'||e.key==='ArrowUp'){
            e.preventDefault();const items=[...menu.querySelectorAll('button:not(:disabled)')];
            const index=items.indexOf(document.activeElement);
            items[(index+(e.key==='ArrowDown'?1:-1)+items.length)%items.length]?.focus();
          }
        });
        control.addEventListener('change',syncTitle);
        new MutationObserver(syncTitle).observe(control,{childList:true,subtree:true,attributes:true,attributeFilter:['disabled']});
        syncTitle();wrap.append(trigger,menu,control);return wrap;
      };
      const dismissReaderMenus=e=>{if(!e.target.closest?.('.r6-reader-option'))closeReaderMenus();};
      document.addEventListener('pointerdown',dismissReaderMenus);
      panel.addEventListener('close',()=>{document.removeEventListener('pointerdown',dismissReaderMenus);closeReaderMenus();},{once:true});
      const controls = document.createElement('div');
      controls.className = 'r6-reader-controls';
      controls.append(play,wrapSelect(rate,'<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24" aria-hidden="true"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M19.46 10a1 1 0 0 0-.07 1a7.6 7.6 0 0 1 .52 1.81a8 8 0 0 1-.69 4.73a1 1 0 0 1-.89.53H5.68a1 1 0 0 1-.89-.54A8 8 0 0 1 13 6.06a7.7 7.7 0 0 1 2.11.56a1 1 0 0 0 1-.07a1 1 0 0 0-.17-1.76A10 10 0 0 0 3.35 19a2 2 0 0 0 1.72 1h13.85a2 2 0 0 0 1.74-1a10 10 0 0 0 .55-8.89a1 1 0 0 0-1.75-.11"/><path fill="currentColor" d="M10.59 12.59a2 2 0 0 0 2.83 2.83l5.66-8.49z"/></svg>'),wrapSelect(voice,'<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16" aria-hidden="true"><path d="M0 0h16v16H0z" fill="none"/><path fill="currentColor" d="m10.878.282l.348 1.071a2.2 2.2 0 0 0 1.398 1.397l1.072.348l.021.006a.423.423 0 0 1 0 .798l-1.071.348a2.2 2.2 0 0 0-1.399 1.397l-.348 1.07a.423.423 0 0 1-.798 0l-.348-1.07a2.2 2.2 0 0 0-1.399-1.403l-1.072-.348a.423.423 0 0 1 0-.798l1.072-.348a2.2 2.2 0 0 0 1.377-1.397l.348-1.07a.423.423 0 0 1 .799 0m4.905 7.931l-.765-.248a1.58 1.58 0 0 1-1-.999l-.248-.764a.302.302 0 0 0-.57 0l-.25.764a1.58 1.58 0 0 1-.983.999l-.765.248a.303.303 0 0 0 0 .57l.765.249a1.58 1.58 0 0 1 1 1.002l.248.764a.302.302 0 0 0 .57 0l.249-.764a1.58 1.58 0 0 1 .999-.999l.765-.248a.303.303 0 0 0 0-.57zm-3.027 3.557c.219.149.477.229.746.23q.13 0 .256-.018a7 7 0 1 1-4.976-10.94c-.06.18-.16.34-.29.47s-.29.24-.45.29l-1.091.35c-.28.101-.52.281-.69.522c-.17.24-.261.52-.261.821s.09.581.26.821s.41.431.71.531l1.062.35c.15.051.29.131.47.291c.11.11.2.24.29.471l.179.54A.5.5 0 0 0 8.5 7v2a.5.5 0 0 0 1 0V7.59q.078.079.173.153q.21.15.45.21c-.08.17-.12.361-.12.551c0 .27.08.531.24.752c.161.22.381.38.651.48l.761.25c.08.03.16.08.22.14c.07.061.11.141.14.221l.26.802c.1.25.26.46.481.62M7 6a.5.5 0 0 0-1 0v4a.5.5 0 0 0 1 0zM4 9a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-1 0v1A.5.5 0 0 0 4 9"/></svg>'),readerTitle);
      audio.append(controls,seek,status);
      status.style.cssText = 'position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap;border:0';
      const showAudioError = () => { status.style.cssText = 'font-size:12px;color:var(--muted,#595959);margin:0'; };
      audioSlot.replaceChildren(audio);
      audioSlot.hidden = false;
      const synth = window.speechSynthesis;
      if (!synth || !window.SpeechSynthesisUtterance) {
        play.disabled = rate.disabled = voice.disabled = true;
        showAudioError();status.textContent = 'Tarayıcınız sesli okumayı desteklemiyor.';
      } else {
        let voices = [], index = 0, state = 'idle', generation = 0, current = null;
        const parts = [];
        for (const node of body.querySelectorAll('p,li')) {
          const text = node.textContent.trim();
          const sentences = typeof Intl.Segmenter === 'function' ? Array.from(new Intl.Segmenter('tr',{granularity:'sentence'}).segment(text),x=>x.segment) : text.match(/[^.!?]+[.!?]*/g)||[text];
          for (const sentence of sentences) {
            let chunk = '';
            for (const word of sentence.trim().split(/\s+/)) {
              if (chunk && chunk.length+word.length>180) {parts.push({text:chunk,node});chunk='';}
              chunk += (chunk?' ':'')+word;
            }
            if(chunk)parts.push({text:chunk,node});
          }
        }
        const offsets = [0];
        for (const part of parts) offsets.push(offsets[offsets.length-1] + part.text.trim().split(/\s+/).length);
        const total = offsets[offsets.length-1] || 1;
        const updateProgress = (words = offsets[index] || 0) => {
          const percent = Math.max(0,Math.min(100,words/total*100));
          seek.style.setProperty('--read-progress',percent+'%');
          liquidProgress=percent/100;drawLiquid();
          seekInput.value = String(Math.round(percent));
          seekInput.setAttribute('aria-valuetext',Math.round(percent)+'%');
        };
        seekInput.disabled = !parts.length;
        updateProgress();
        seekInput.addEventListener('input',()=>{
          const target = Number(seekInput.value)*total/100;
          let next = 0;
          while(next+1<parts.length && offsets[next+1]<=target) next++;
          if(state==='playing'){generation++;synth.cancel();}
          index=next;updateProgress();
          if(state==='playing')speak();
        });
        const loadVoices = () => {
          const selected = voice.value;
          voices = synth.getVoices().filter(v=>/^tr(?:[-_]|$)/i.test(v.lang));
          voice.replaceChildren(new Option('Varsayılan ses',''));
          for(const v of voices){
            const name=v.name.replace(/\s*[-–—]\s*Turkish(?:\s*\(Turkey\))?\s*$/i,'').trim();
            voice.add(new Option(name||v.name,v.voiceURI));
          }
          if(voices.some(v=>v.voiceURI===selected))voice.value=selected;
        };
        loadVoices(); synth.addEventListener('voiceschanged',loadVoices);
        const clear = () => {if(current){current.style.outline='';current.style.outlineOffset='';current=null;}};
        const reset = (message='') => {
          generation++; if(state!=='idle')synth.cancel(); state='idle'; index=0; clear();
          setPlayLabel('Sesli dinle');setPlayIcon(false);audio.dataset.playing='false';stopLiquid();updateProgress(message==='Okuma tamamlandı.'?total:0);status.textContent=message;
          if(message==='Sesli okuma başlatılamadı.')showAudioError();
        };
        const speak = () => {
          if(!panel.open || index>=parts.length){reset('Okuma tamamlandı.');return;}
          const token=++generation, part=parts[index];
          const utterance=new SpeechSynthesisUtterance(part.text);
          utterance.lang='tr-TR';utterance.rate=Number(rate.value)||1;
          const selected=voices.find(v=>v.voiceURI===voice.value)||voices[0];
          if(selected)utterance.voice=selected;
          clear();current=part.node;current.style.outline='2px solid var(--accent,#0b5dd7)';current.style.outlineOffset='3px';
          status.style.cssText = 'position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap;border:0';
          status.textContent='Okunuyor…';
          audio.dataset.playing='true';updateProgress();startLiquid();
          utterance.onboundary=e=>{if(token===generation&&state==='playing'&&Number.isFinite(e.charIndex)){const prefix=part.text.slice(0,e.charIndex).trim();updateProgress(offsets[index]+(prefix?prefix.split(/\s+/).length:0));}};
          utterance.onend=()=>{if(token===generation&&state==='playing'){index++;speak();}};
          utterance.onerror=()=>{if(token===generation)reset('Sesli okuma başlatılamadı.');};
          synth.speak(utterance);
        };
        play.addEventListener('click',()=>{
          if(state==='playing'){generation++;synth.cancel();state='paused';audio.dataset.playing='false';stopLiquid();setPlayLabel('Devam et');setPlayIcon(false);status.textContent='Duraklatıldı.';}
          else{state='playing';setPlayLabel('Duraklat');setPlayIcon(true);speak();}
        });

        for(const control of [rate,voice])control.addEventListener('change',()=>{updateProgress();if(state==='playing'){generation++;synth.cancel();speak();}});
        panel.addEventListener('close',()=>{reset();synth.removeEventListener('voiceschanged',loadVoices);},{once:true});
      }
    } catch (error) {
      if (!panel.open) return;
      content.classList.add('is-error');
      const message = document.createElement('p');
      message.textContent = error instanceof Error && error.message && !(error instanceof TypeError) && !(error instanceof SyntaxError) && error.message !== 'Empty summary' ? error.message : 'Özet şu anda hazırlanamadı. Tekrar deneyebilirsiniz.';
      const retry = document.createElement('button');
      retry.type = 'button';
      retry.className = 'hap r6-summary-retry';
      retry.textContent = 'Tekrar dene';
      retry.addEventListener('click', () => {
        panel.addEventListener('close', () => button.click(), {once:true});
        panel.close();
      });
      content.replaceChildren(message,retry);
    } finally {
      panel.removeAttribute('aria-busy');
    }
  });
})();


// Keep landscape-only galleries compact; enlarge only galleries containing portrait photos.
(() => {
  const selector = '.yazi .medya-k > a.medya > img.post__media-image';
  const orient = image => {
    if (!image.matches?.(selector) || !image.naturalWidth || !image.naturalHeight) return;
    image.classList.toggle('r6-feed-landscape', image.naturalWidth >= image.naturalHeight);
    image.classList.toggle('r6-feed-portrait', image.naturalHeight > image.naturalWidth);
  };
  document.addEventListener('load', event => orient(event.target), true);
  document.querySelectorAll(selector).forEach(orient);
})();
