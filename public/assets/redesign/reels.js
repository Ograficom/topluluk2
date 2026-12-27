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
    if (type === 'x') url.searchParams.set('theme', document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light');
    const frame = document.createElement('iframe');
    frame.src = url;
    frame.title = reel.getAttribute('aria-label') || 'Video';
    frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen; clipboard-write';
    frame.allowFullscreen = true;
    frame.referrerPolicy = 'strict-origin-when-cross-origin';
    stage(reel).append(frame);
  };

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
      if (reel === active) mountFrame(reel);
    }, { once: true });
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
    list.querySelectorAll('[data-reel-ses]').forEach(button => {
      button.setAttribute('aria-pressed', String(on));
      button.setAttribute('aria-label', on ? 'Sesi kapat' : 'Sesi aç');
    });
  };

  const stop = reel => {
    const current = player(reel);
    if (current?.tagName === 'VIDEO') { current.pause(); current.removeAttribute('src'); current.load(); }
    current?.remove();
    pauseMark(reel, false);
  };

  const activate = reel => {
    if (reel === active) return;
    if (active) stop(active);
    active = reel;
    if (reel.dataset.video) play(reel, mountVideo(reel));
    else mountFrame(reel);
    syncSound();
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
        current.remove();
        mountFrame(active);
      }
    }
    syncSound();
  };

  root.addEventListener('click', async event => {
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
    if (event.target.closest?.('input,textarea,select,[contenteditable],[role=dialog],[role=menu]')) return;
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); go(event.key === 'ArrowDown' ? 1 : -1); }
    else if (event.key === 'm') toggleSound();
  });

  document.addEventListener('visibilitychange', () => {
    const video = active && player(active);
    if (video?.tagName !== 'VIDEO') return;
    if (document.hidden) video.pause();
    else if (!stage(active).querySelector('.reel-dur')) play(active, video);
  });

  reels().forEach(reel => observer.observe(reel));
})();
