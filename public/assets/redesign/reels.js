/* Reels akışı: ekrandaki video kendiliğinden (sessiz) başlar, ekrandan çıkan durur. Oynatıcı yalnız sırası gelince kurulur. */
(() => {
  const root = document.querySelector('[data-reels]');
  const list = root?.querySelector('[data-reels-liste]');
  if (!list) return;

  let active = null;
  let sound = false; // tarayıcılar sesli otomatik oynatmayı engeller; ses kullanıcı açınca sonraki videolarda da açık kalır
  let page = Number(root.dataset.sayfa) || 1;
  let more = root.dataset.devam === '1';
  let loading = false;

  const phone = matchMedia('(max-width:900px)');

  const reels = () => [...list.querySelectorAll('[data-reel]')];
  const stage = reel => reel.querySelector('[data-reel-sahne]');
  const player = reel => stage(reel).querySelector('video,iframe');
  const toast = (type, message) => window.ografiToast?.(message, { type });

  const pauseMark = (reel, on) => {
    stage(reel).querySelector('.reel-dur')?.remove();
    if (!on) return;
    const mark = document.createElement('span');
    mark.className = 'reel-dur';
    mark.setAttribute('aria-hidden', 'true');
    mark.innerHTML = '<svg viewBox="0 0 24 24"><path d="M6 5.96v12.08a1.2 1.2 0 0 0 1.83 1.02l9.73-6.04a1.2 1.2 0 0 0 0-2.04L7.83 4.94A1.2 1.2 0 0 0 6 5.96z" transform="translate(1.6 0)"/></svg>';
    stage(reel).append(mark);
  };

  const play = (reel, video) => {
    video.muted = !sound;
    video.play().then(() => pauseMark(reel, false)).catch(error => {
      if (error.name !== 'NotAllowedError' || reel !== active) return;
      if (!video.muted) { video.muted = true; video.play().catch(() => pauseMark(reel, true)); syncSound(); }
      else pauseMark(reel, true);
    });
  };

  const mountFrame = reel => {
    if (!reel.dataset.gomulu) return;
    const url = new URL(reel.dataset.gomulu);
    const type = reel.dataset.tur;
    if (sound && (type === 'youtube' || type === 'facebook')) url.searchParams.set('mute', '0');
    if (sound && type === 'tiktok') url.searchParams.delete('muted');
    const full = phone.matches && (type === 'youtube' || type === 'tiktok');
    if (full && type === 'youtube') {
      url.searchParams.set('controls', '0');
      url.searchParams.set('fs', '0');
      url.searchParams.set('origin', location.origin);
    }
    if (full && type === 'tiktok') url.searchParams.set('controls', '0');
    if (type === 'x') url.searchParams.set('theme', document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light');
    const frame = document.createElement('iframe');
    frame.src = url;
    frame.title = reel.getAttribute('aria-label') || 'Video';
    frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen; clipboard-write';
    frame.allowFullscreen = true;
    frame.referrerPolicy = 'strict-origin-when-cross-origin';
    stage(reel).append(frame);
    if (full) coverFrame(reel, frame);
  };

  // Telefonda oynatıcı ekranı kaplar; parmak hareketini içine almasın diye üstüne saydam bir katman konur:
  // kaydırınca akış ilerler, dokununca video durur ya da sürer.
  const command = (reel, frame, name) => {
    if (reel.dataset.tur === 'youtube') frame.contentWindow?.postMessage(JSON.stringify({ event: 'command', func: name + 'Video', args: [] }), 'https://www.youtube-nocookie.com');
    else frame.contentWindow?.postMessage({ type: name, 'x-tiktok-player': true }, 'https://www.tiktok.com');
  };
  const coverFrame = (reel, frame) => {
    const layer = document.createElement('div');
    layer.className = 'reel-dokun';
    layer.addEventListener('click', () => {
      const playing = frame.dataset.oynuyor === '1';
      command(reel, frame, playing ? 'pause' : 'play');
      pauseMark(reel, playing);
    });
    stage(reel).append(layer);
    // YouTube durumunu ancak dinlendiğini bilince bildirir; hazır olana dek birkaç kez haber verilir.
    let tries = 0;
    const hello = window.setInterval(() => {
      if (!frame.isConnected || frame.dataset.oynuyor || ++tries > 16) return window.clearInterval(hello);
      if (reel.dataset.tur === 'youtube') frame.contentWindow?.postMessage(JSON.stringify({ event: 'listening', id: 1, channel: 'widget' }), 'https://www.youtube-nocookie.com');
    }, 500);
    // Kendiliğinden başlamadıysa (tarayıcı engeli, kapalı video) katman kalkar, oynatıcıya doğrudan dokunulabilir.
    window.setTimeout(() => { if (frame.dataset.oynuyor !== '1') layer.remove(); }, 8000);
  };
  window.addEventListener('message', event => {
    const frame = active && stage(active).querySelector('iframe');
    if (!frame || event.source !== frame.contentWindow) return;
    let state;
    if (event.origin === 'https://www.youtube-nocookie.com' && typeof event.data === 'string') {
      try {
        const data = JSON.parse(event.data);
        state = data.event === 'onStateChange' ? data.info : data.info?.playerState;
      } catch (_) { return; }
    } else if (event.origin === 'https://www.tiktok.com' && event.data?.type === 'onStateChange') state = event.data.value;
    if (state === 1) { frame.dataset.oynuyor = '1'; if (stage(active).querySelector('.reel-dokun')) pauseMark(active, false); }
    else if (state === 2) frame.dataset.oynuyor = '0';
  });

  const mountVideo = reel => {
    const video = document.createElement('video');
    video.src = reel.dataset.video;
    video.muted = true;
    video.loop = true;
    video.playsInline = true;
    video.preload = 'auto';
    const poster = stage(reel).querySelector('.reel-kapak')?.src;
    if (poster) video.poster = poster;
    // Platformların doğrudan adresleri zamanla geçersiz olur: gömülü oynatıcıya geç.
    video.addEventListener('error', () => {
      delete reel.dataset.video;
      video.remove();
      if (reel === active) { mountFrame(reel); syncSound(); }
    }, { once: true });
    // Kutu videonun gerçek oranına uyar; düğmeler videonun hemen yanında durur.
    video.addEventListener('loadedmetadata', () => {
      if (!video.videoWidth) return;
      const ratio = video.videoWidth / video.videoHeight;
      reel.style.setProperty('--oran', ratio.toFixed(4));
      reel.classList.toggle('yatay', ratio > 1);
    });
    video.addEventListener('click', () => {
      if (video.paused) play(reel, video);
      else { video.pause(); pauseMark(reel, true); }
    });
    stage(reel).append(video);
    return video;
  };

  const syncSound = () => {
    const video = active && player(active);
    const on = video?.tagName === 'VIDEO' ? !video.muted : sound;
    const button = root.querySelector('[data-reel-ses]');
    button.hidden = !video || (video.tagName === 'IFRAME' && !['youtube', 'tiktok', 'facebook'].includes(active.dataset.tur));
    button.setAttribute('aria-pressed', String(on));
    button.setAttribute('aria-label', on ? 'Sesi kapat' : 'Sesi aç');
  };

  const stop = reel => {
    const current = player(reel);
    if (current?.tagName === 'VIDEO') { current.pause(); current.removeAttribute('src'); current.load(); }
    current?.remove();
    stage(reel).querySelector('.reel-dokun')?.remove();
    pauseMark(reel, false);
  };

  const activate = reel => {
    if (reel === active) return;
    if (active) stop(active);
    active = reel;
    if (reel.dataset.video) play(reel, mountVideo(reel));
    else mountFrame(reel);
    syncSound();
    syncComments();
    const all = reels();
    const index = all.indexOf(reel);
    root.querySelector('[data-reels-git="-1"]').disabled = index === 0;
    root.querySelector('[data-reels-git="1"]').disabled = index === all.length - 1 && !more;
    if (index >= all.length - 3) loadMore();
  };

  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => { if (entry.isIntersecting) activate(entry.target); });
  }, { root: list, threshold: 0.6 });

  async function loadMore() {
    if (loading || !more) return;
    loading = true;
    try {
      const response = await fetch(`${root.dataset.adres}?sayfa=${page + 1}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      if (!response.ok) return;
      const data = await response.json();
      page += 1;
      more = data.more;
      const known = new Set(reels().map(reel => reel.dataset.reel));
      const box = document.createElement('template');
      box.innerHTML = data.html;
      box.content.querySelectorAll('[data-reel]').forEach(reel => {
        if (known.has(reel.dataset.reel)) return;
        list.append(reel);
        observer.observe(reel);
      });
      syncSound();
      root.querySelector('[data-reels-git="1"]').disabled = reels().indexOf(active) === reels().length - 1 && !more;
    } catch (_) { /* bağlantı yok: sonraki kaydırmada yeniden denenir */ } finally {
      loading = false;
    }
  }

  const go = step => {
    const all = reels();
    const target = all[all.indexOf(active) + step];
    if (!target) { if (step > 0) loadMore(); return; }
    target.scrollIntoView({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion:reduce)').matches ? 'auto' : 'smooth' });
  };

  const toggleSound = () => {
    const current = active && player(active);
    if (!current) return;
    if (current.tagName === 'VIDEO') {
      sound = current.muted;
      current.muted = !sound;
    } else {
      sound = !sound;
      if (active.dataset.tur === 'youtube') {
        current.contentWindow?.postMessage(JSON.stringify({ event: 'command', func: sound ? 'unMute' : 'mute', args: [] }), 'https://www.youtube-nocookie.com');
      } else {
        stop(active);
        mountFrame(active);
      }
    }
    syncSound();
  };

  const like = async button => {
    if (button.disabled) return;
    const count = button.querySelector('small');
    const apply = (on, total) => {
      button.setAttribute('aria-pressed', String(on));
      button.setAttribute('aria-label', on ? 'Beğeniyi geri al' : 'Beğen');
      count.dataset.sayi = total;
      count.textContent = total > 0 ? new Intl.NumberFormat('tr-TR').format(total) : '';
    };
    const was = button.getAttribute('aria-pressed') === 'true';
    const total = Number(count.dataset.sayi) || 0;
    apply(!was, Math.max(0, total + (was ? -1 : 1)));
    button.disabled = true;
    try {
      const response = await fetch(button.dataset.reelBegen, {
        method: 'POST', credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
      });
      if (!response.ok) throw new Error();
      const data = await response.json();
      apply(data.reaction === 'like', Number(data.likes) || 0);
    } catch (_) {
      apply(was, total);
      toast('error', 'Beğeni kaydedilemedi.');
    } finally {
      button.disabled = false;
    }
  };

  // Yorumlar: açık videonun yorumları yandaki (telefonda alttaki) kutuda; video değişince kutu da değişir.
  const panel = root.querySelector('[data-reels-yorum]');
  const box = panel.querySelector('[data-ry-liste]');
  const form = panel.querySelector('[data-ry-form]');
  const commentButton = () => active?.querySelector('[data-reel-yorum]');
  let shown = null; // kutuda yorumları duran düğme

  const request = async (url, options = {}) => {
    const response = await fetch(url, {
      credentials: 'same-origin', ...options,
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
      const messages = { 401: 'Önce giriş yapmalısın.', 419: 'Oturumun yenilendi. Sayfayı yenileyip tekrar dene.', 429: 'Çok hızlısın. Biraz sonra yeniden dene.' };
      throw new Error(messages[response.status] || (response.status === 422 && data.message) || (response.status === 403 ? 'Bunun için e-posta adresini doğrulamalısın ya da yetkin yok.' : 'İşlem tamamlanamadı.'));
    }
    return data;
  };
  const setCount = (button, total) => {
    const text = total > 0 ? new Intl.NumberFormat('tr-TR').format(total) : '';
    button.querySelector('small').textContent = text;
    if (button === shown) panel.querySelector('[data-ry-sayi]').textContent = text;
  };
  const note = text => {
    const line = document.createElement('p');
    line.className = 'ry-bos';
    line.textContent = text;
    box.replaceChildren(line);
  };
  const loadComments = async (button, before) => {
    try {
      const data = await request(button.dataset.reelYorum + (before ? `?once=${before}` : ''));
      if (button !== shown) return;
      box.querySelector('.ry-fazla')?.remove();
      if (!before) box.replaceChildren();
      box.insertAdjacentHTML('beforeend', data.html);
      setCount(button, data.count);
      if (!box.querySelector('[data-ry]')) note('Henüz yorum yok. İlk yorumu sen yaz.');
      if (data.more) {
        const next = document.createElement('button');
        next.type = 'button';
        next.className = 'ry-fazla';
        next.textContent = 'Daha fazla göster';
        next.addEventListener('click', () => { next.disabled = true; loadComments(button, [...box.querySelectorAll('[data-ry]')].at(-1).dataset.ry); });
        box.append(next);
      }
    } catch (error) {
      if (button !== shown) return;
      if (before) { box.querySelector('.ry-fazla').disabled = false; toast('error', error.message); } else note(error.message);
    }
  };
  const closeComments = () => {
    if (!shown) return;
    const button = shown;
    shown = null;
    button.setAttribute('aria-expanded', 'false');
    panel.hidden = true;
    root.querySelector('.reels-perde').hidden = true;
    root.classList.remove('yorumda');
    if (panel.contains(document.activeElement) || document.activeElement === document.body) button.focus({ preventScroll: true });
  };
  const openComments = button => {
    shown?.setAttribute('aria-expanded', 'false');
    shown = button;
    button.setAttribute('aria-expanded', 'true');
    panel.hidden = false;
    root.querySelector('.reels-perde').hidden = false;
    root.classList.add('yorumda');
    panel.querySelector('[data-ry-sayi]').textContent = button.querySelector('small').textContent;
    note('Yorumlar yükleniyor…');
    box.scrollTop = 0;
    loadComments(button);
  };
  function syncComments() {
    const button = commentButton();
    if (panel.hasAttribute('data-acilis')) {
      panel.removeAttribute('data-acilis');
      if (button) openComments(button);
    } else if (shown && button !== shown) {
      if (button) openComments(button); else closeComments();
    }
  }
  form?.addEventListener('submit', async event => {
    event.preventDefault();
    const field = form.elements.body;
    const send = form.querySelector('button');
    const button = shown;
    if (!button || send.disabled || !field.value.trim()) return;
    send.disabled = true;
    try {
      const data = await request(button.dataset.reelYorum, { method: 'POST', body: JSON.stringify({ body: field.value.trim() }) });
      field.value = '';
      setCount(button, data.count);
      if (button === shown) {
        box.querySelector('.ry-bos')?.remove();
        box.insertAdjacentHTML('afterbegin', data.html);
        box.scrollTop = 0;
      }
    } catch (error) {
      toast('error', error.message);
    } finally {
      send.disabled = false;
    }
  });
  form?.elements.body.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && !phone.matches) { event.preventDefault(); form.requestSubmit(); }
  });
  const removeComment = async remove => {
    if (!window.confirm('Bu yorum silinsin mi?')) return;
    const button = shown;
    remove.disabled = true;
    try {
      const data = await request(remove.dataset.rySil, { method: 'DELETE' });
      remove.closest('[data-ry]').remove();
      if (button) setCount(button, data.count);
      if (button === shown && !box.querySelector('[data-ry]')) note('Henüz yorum yok. İlk yorumu sen yaz.');
    } catch (error) {
      remove.disabled = false;
      toast('error', error.message);
    }
  };

  // Geldiği Ografi sayfasına döner; dışarıdan gelindiyse bağlantı ana sayfaya gider.
  const close = event => {
    if (!document.referrer.startsWith(location.origin + '/') || history.length < 2) return false;
    event.preventDefault();
    history.back();
    return true;
  };

  root.addEventListener('click', async event => {
    const heart = event.target.closest('button[data-reel-begen]');
    if (heart) return like(heart);
    const talk = event.target.closest('[data-reel-yorum]');
    if (talk) {
      if (talk === shown) return closeComments();
      openComments(talk);
      if (!phone.matches) (form?.elements.body || panel.querySelector('[data-reels-yorum-kapat]')).focus({ preventScroll: true });
      return;
    }
    if (event.target.closest('[data-reels-yorum-kapat]')) return closeComments();
    const trash = event.target.closest('[data-ry-sil]');
    if (trash) return removeComment(trash);
    const exit = event.target.closest('[data-reels-kapat]');
    if (exit) return close(event);
    const step = event.target.closest('[data-reels-git]');
    if (step) return go(Number(step.dataset.reelsGit));
    if (event.target.closest('[data-reel-ses]')) return toggleSound();
    const share = event.target.closest('[data-reel-paylas]');
    if (!share) return;
    const url = share.dataset.reelPaylas;
    try {
      if (navigator.share && matchMedia('(pointer:coarse)').matches) await navigator.share({ url, title: share.closest('[data-reel]').getAttribute('aria-label') });
      else { await navigator.clipboard.writeText(url); toast('success', 'Bağlantı kopyalandı.'); }
    } catch (error) {
      if (error.name !== 'AbortError') toast('error', 'Bağlantı kopyalanamadı.');
    }
  });

  document.addEventListener('keydown', event => {
    if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey) return;
    if (event.key === 'Escape' && shown) return closeComments();
    if (event.target.closest?.('input,textarea,select,[contenteditable],[role=dialog],[role=menu]')) return;
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); go(event.key === 'ArrowDown' ? 1 : -1); }
    else if (event.key === 'm') toggleSound();
    else if (event.key === 'Escape' && !close(event)) location.href = root.querySelector('[data-reels-kapat]').href;
  });

  document.addEventListener('visibilitychange', () => {
    const video = active && player(active);
    if (video?.tagName !== 'VIDEO') return;
    if (document.hidden) video.pause();
    else if (!stage(active).querySelector('.reel-dur')) play(active, video);
  });

  // Akış tam ekrandır: arkada kalan menüler klavyeyle gezilmesin.
  document.querySelectorAll('.ust,.sol,.sag,.alt-menu').forEach(part => { part.inert = true; });
  reels().forEach(reel => observer.observe(reel));
})();
