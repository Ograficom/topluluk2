/* Reels akışı: ekrandaki video kendiliğinden ve sesli başlar, ekrandan çıkan durur. Oynatıcı yalnız sırası gelince kurulur. */
(() => {
  const root = document.querySelector('[data-reels]');
  const list = root?.querySelector('[data-reels-liste]');
  if (!list) return;

  let active = null;
  let sound = true; // istenen durum; kullanıcı kapatırsa sonraki videolarda da kapalı kalır
  // Tarayıcı, sayfaya hiç dokunulmadan sesli oynatmaya izin vermeyebilir. O zaman video sessiz başlar, ilk dokunuşta ses açılır.
  let frameBlocked = !navigator.userActivation?.hasBeenActive;
  let volume = 1; // 0–1; son seçilen düzey bu tarayıcıda hatırlanır
  try { volume = Math.min(1, Math.max(0.01, Number(localStorage.getItem('reels-ses')) || 1)); } catch (_) { /* depolama kapalı */ }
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

  const youtube = (frame, func, ...args) => frame.contentWindow?.postMessage(JSON.stringify({ event: 'command', func, args }), 'https://www.youtube-nocookie.com');

  // Başka bir videonun sesini kullanan reels: videonun kendisi hep sessizdir, ses ayrı çalar (voice). Ses kaldırıldıysa hiç ses çıkmaz.
  const silenced = reel => reel?.dataset.ses === '' && Boolean(reel.dataset.video);
  const voice = video => video.ayriSes || video;
  const playVoice = video => video.ayriSes?.play().catch(error => {
    if (error.name !== 'NotAllowedError' || video.ayriSes.muted) return;
    video.ayriSes.muted = true;
    syncSound();
  });
  // iPhone ses iznini oynatıcı öğesine verir; bu yüzden aynı video ve ses öğesi her reels'te yeniden kullanılır.
  const pool = { video: document.createElement('video'), audio: new Audio(), use: null };
  const addVoice = (reel, video, signal) => {
    video.ayriSes = null;
    if (!reel.dataset.ses) return;
    const audio = pool.audio;
    audio.src = reel.dataset.ses;
    audio.loop = true;
    video.ayriSes = audio;
    const align = () => { if (audio.duration) audio.currentTime = video.currentTime % audio.duration; };
    video.addEventListener('seeked', align, { signal });
    video.addEventListener('playing', () => { align(); playVoice(video); }, { signal });
    ['pause', 'waiting', 'emptied'].forEach(name => video.addEventListener(name, () => audio.pause(), { signal }));
  };

  const play = (reel, video) => {
    voice(video).muted = !sound;
    voice(video).volume = volume;
    if (video.ayriSes || silenced(reel)) video.muted = true;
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
    const loud = sound && !frameBlocked;
    if (loud && (type === 'youtube' || type === 'facebook')) url.searchParams.set('mute', '0');
    if (loud && type === 'tiktok') url.searchParams.delete('muted');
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
    // YouTube düzeyi ancak oynatıcı hazır olunca kabul eder; hazır olduğu an bilinmediğinden birkaç kez söylenir.
    if (type === 'youtube') frame.addEventListener('load', () => [200, 1000, 2500].forEach(wait => window.setTimeout(() => youtube(frame, 'setVolume', Math.round(volume * 100)), wait)));
    reel.classList.add('caliyor');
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
    if (state === 1 || state === 2) active.classList.toggle('caliyor', state === 1);
    if (state === 1) { frame.dataset.oynuyor = '1'; if (stage(active).querySelector('.reel-dokun')) pauseMark(active, false); }
    else if (state === 2) frame.dataset.oynuyor = '0';
  });

  const mountVideo = reel => {
    pool.use?.abort();
    pool.use = new AbortController();
    const { signal } = pool.use;
    const video = pool.video;
    video.src = reel.dataset.video;
    video.loop = true;
    video.playsInline = true;
    video.preload = 'auto';
    addVoice(reel, video, signal);
    video.addEventListener('playing', () => reel.classList.add('caliyor'), { signal });
    ['pause', 'waiting', 'emptied'].forEach(name => video.addEventListener(name, () => reel.classList.remove('caliyor'), { signal }));
    const poster = stage(reel).querySelector('.reel-kapak')?.src;
    if (poster) video.poster = poster; else video.removeAttribute('poster');
    // Platformların doğrudan adresleri zamanla geçersiz olur: gömülü oynatıcıya geç.
    video.addEventListener('error', () => {
      delete reel.dataset.video;
      video.remove();
      if (reel === active) { mountFrame(reel); placeSound(); syncSound(); }
    }, { once: true, signal });
    // Kutu videonun gerçek oranına uyar; düğmeler videonun hemen yanında durur.
    video.addEventListener('loadedmetadata', () => {
      if (!video.videoWidth) return;
      const ratio = video.videoWidth / video.videoHeight;
      reel.style.setProperty('--oran', ratio.toFixed(4));
      reel.classList.toggle('yatay', ratio > 1);
    }, { signal });
    video.addEventListener('click', () => {
      if (video.paused) play(reel, video);
      else { video.pause(); pauseMark(reel, true); }
    }, { signal });
    stage(reel).append(video);
    return video;
  };

  // Ses çubuğu: iPhone sayfaların ses düzeyini değiştirmesine izin vermez; TikTok ve Facebook oynatıcısı yalnız aç/kapat bilir.
  const soundBox = root.querySelector('[data-reels-ses]');
  const level = root.querySelector('[data-reel-duzey]');
  const deviceLevel = (() => { const probe = document.createElement('video'); probe.volume = 0.5; return probe.volume === 0.5; })();
  const canLevel = () => deviceLevel && Boolean(active) && !silenced(active) && (player(active)?.tagName === 'VIDEO' || active.dataset.tur === 'youtube');
  let soundTimer = 0;
  let dragging = false;
  const soundArea = () => active?.querySelector('[data-reel-ses-alan]');
  // Dışarıdan sesi açılıp kapatılabilen oynatıcılar (Instagram ve X yalnız kendi içinden)
  const canToggle = () => Boolean(active) && !silenced(active) && (player(active)?.tagName === 'VIDEO' || ['youtube', 'tiktok', 'facebook'].includes(active.dataset.tur));
  const closeSound = () => { window.clearTimeout(soundTimer); soundBox.classList.remove('acik'); };
  // Ses kutusu açık videonun plağının yanına taşınır ve o sesi anlatır.
  const placeSound = () => {
    closeSound();
    const area = soundArea();
    if (!area) return;
    area.append(soundBox);
    soundBox.querySelector('[data-ses-ad]').textContent = area.dataset.ad;
    const use = soundBox.querySelector('[data-ses-kullan]');
    use.hidden = !area.dataset.sayfa;
    if (area.dataset.sayfa) { use.href = area.dataset.sayfa; use.querySelector('span').textContent = area.dataset.kullan; }
    const text = silenced(active) ? 'Bu ses artık kullanılamıyor.'
      : !canToggle() ? `Sesi ${area.dataset.kaynak} oynatıcısından aç.`
        : area.dataset.kaynak && !area.dataset.sayfa ? `${area.dataset.kaynak} sesi yeniden kullanılamaz.` : '';
    soundBox.querySelector('[data-ses-not]').textContent = text;
  };
  const closeSoundLater = wait => {
    window.clearTimeout(soundTimer);
    soundTimer = window.setTimeout(() => { if (!dragging) closeSound(); }, wait);
  };
  const openSound = () => {
    window.clearTimeout(soundTimer);
    soundBox.classList.add('acik');
  };

  const syncSound = () => {
    const video = active && player(active);
    const on = canToggle() && (video?.tagName === 'VIDEO' ? !voice(video).muted : sound && !frameBlocked);
    const button = soundArea()?.querySelector('[data-reel-ses]');
    level.value = on ? Math.round(volume * 100) : 0;
    level.style.setProperty('--dolu', `${level.value}%`);
    soundBox.querySelector('.ses-duzey').hidden = !canLevel();
    if (!button) return;
    button.setAttribute('aria-pressed', String(on));
    button.setAttribute('aria-label', on ? 'Sesi kapat' : 'Sesi aç');
  };

  const stop = reel => {
    const current = player(reel);
    if (current?.tagName === 'VIDEO') { pool.use?.abort(); current.pause(); current.ayriSes?.pause(); current.removeAttribute('src'); current.load(); }
    current?.remove();
    reel.classList.remove('caliyor', 'yukleniyor');
    if (reel.querySelector('.tepki-sec')) document.body.click(); // açık tepki kutusu eski videoda kalmasın
    stage(reel).querySelector('.reel-dokun')?.remove();
    pauseMark(reel, false);
  };

  // Yükleniyor iskeleti: görüntü (kapak ya da videonun ilk karesi) gelince yumuşakça kaybolur; en çok 2,5 saniye bekler.
  const ready = reel => {
    reel.classList.remove('yukleniyor');
    const cover = reel.querySelector('.reel-iskelet');
    if (!cover || cover.classList.contains('gitti')) return;
    cover.classList.add('gitti');
    window.setTimeout(() => cover.remove(), 400);
  };
  const waitMedia = reel => {
    const poster = stage(reel).querySelector('.reel-kapak');
    const media = player(reel);
    if (poster?.complete && poster.naturalWidth) return ready(reel);
    reel.classList.add('yukleniyor');
    poster?.addEventListener('load', () => ready(reel), { once: true });
    media?.addEventListener(media.tagName === 'VIDEO' ? 'loadeddata' : 'load', () => ready(reel), { once: true });
    window.setTimeout(() => ready(reel), 2500);
  };

  const activate = reel => {
    if (reel === active) return;
    if (active) stop(active);
    active = reel;
    if (reel.dataset.video) play(reel, mountVideo(reel));
    else mountFrame(reel);
    waitMedia(reel);
    placeSound();
    syncSound();
    syncComments();
    nextAd();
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
    const waiting = root.querySelector('[data-reels-iskelet]').content.firstElementChild.cloneNode(true);
    list.append(waiting);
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
        waiting.before(reel);
        observer.observe(reel);
      });
      syncSound();
      root.querySelector('[data-reels-git="1"]').disabled = reels().indexOf(active) === reels().length - 1 && !more;
    } catch (_) { /* bağlantı yok: sonraki kaydırmada yeniden denenir */ } finally {
      waiting.remove();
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
    if (!current || !canToggle()) return;
    if (current.tagName === 'VIDEO') {
      sound = voice(current).muted;
      voice(current).volume = volume;
      voice(current).muted = !sound;
      if (!current.paused) playVoice(current);
    } else {
      sound = !sound || frameBlocked;
      frameBlocked = false;
      if (active.dataset.tur === 'youtube') {
        youtube(current, sound ? 'unMute' : 'mute');
        youtube(current, 'setVolume', Math.round(volume * 100));
      } else {
        stop(active);
        mountFrame(active);
      }
    }
    syncSound();
  };

  const setLevel = value => {
    const current = active && player(active);
    if (!current) return;
    sound = value > 0;
    frameBlocked = false;
    if (sound) {
      volume = value / 100;
      try { localStorage.setItem('reels-ses', String(volume)); } catch (_) { /* depolama kapalı */ }
    }
    if (current.tagName === 'VIDEO') {
      voice(current).volume = volume;
      voice(current).muted = !sound;
      if (!current.paused) playVoice(current);
    } else {
      youtube(current, sound ? 'unMute' : 'mute');
      youtube(current, 'setVolume', Math.round(volume * 100));
    }
    syncSound();
  };
  // Tarayıcı sesi engellediyse sayfadaki ilk dokunuş ya da tuş sesi açar. Videoya yapılan o dokunuş videoyu durdurmaz.
  const hushed = () => {
    const current = active && player(active);
    return Boolean(current) && sound && canToggle() && (current.tagName === 'VIDEO' ? voice(current).muted : frameBlocked);
  };
  const unhush = () => {
    const current = player(active);
    frameBlocked = false;
    if (current.tagName === 'VIDEO') {
      voice(current).volume = volume;
      voice(current).muted = false;
      if (!current.paused) playVoice(current);
      else play(active, current);
    } else if (active.dataset.tur === 'youtube') {
      youtube(current, 'unMute');
      youtube(current, 'setVolume', Math.round(volume * 100));
    } else {
      stop(active);
      mountFrame(active);
    }
    syncSound();
  };
  document.addEventListener('click', event => {
    if (!event.isTrusted) return;
    if (!hushed()) { if (!inSound(event.target)) frameBlocked = false; return; }
    if (inSound(event.target)) return;
    if (stage(active).contains(event.target)) event.stopPropagation();
    unhush();
  }, true);
  document.addEventListener('keydown', event => {
    if (!event.isTrusted || event.ctrlKey || event.metaKey || event.altKey || ['Escape', 'Shift', 'Control', 'Alt', 'Meta', 'm', 'M'].includes(event.key) || inSound(event.target)) return;
    if (hushed()) unhush();
  }, true);

  level.addEventListener('input', () => { setLevel(Number(level.value)); openSound(); });
  level.addEventListener('pointerdown', () => { dragging = true; openSound(); });
  ['pointerup', 'pointercancel'].forEach(name => window.addEventListener(name, () => {
    if (!dragging) return;
    dragging = false;
    if (!soundArea()?.matches(':hover') || !matchMedia('(hover:hover)').matches) closeSoundLater(2500);
  }));
  const inSound = target => target instanceof Element && Boolean(soundArea()?.contains(target));
  list.addEventListener('pointerover', event => { if (event.pointerType === 'mouse' && inSound(event.target)) openSound(); });
  list.addEventListener('pointerout', event => { if (event.pointerType === 'mouse' && inSound(event.target) && !inSound(event.relatedTarget)) closeSoundLater(400); });
  list.addEventListener('focusin', event => { if (inSound(event.target) && event.target.matches(':focus-visible')) openSound(); });
  list.addEventListener('focusout', event => { if (inSound(event.target) && !inSound(event.relatedTarget)) closeSoundLater(400); });
  // Fareyle üstüne gelince çubuk zaten açıktır, düğme sesi açar/kapatır. Dokunmatikte ilk dokunuş kutuyu açar (kapalıysa sesi de), sonraki açar/kapatır.
  const pressSound = event => {
    const touch = event.pointerType !== 'mouse' && event.detail > 0;
    const wasOpen = soundBox.classList.contains('acik');
    const on = soundArea().querySelector('[data-reel-ses]').getAttribute('aria-pressed') === 'true';
    if (!touch || wasOpen || !on) toggleSound();
    openSound();
    if (touch) closeSoundLater(5000);
  };
  document.addEventListener('pointerdown', event => { if (!inSound(event.target)) closeSound(); });

  // Reels içi reklam: her videoda, video açıldıktan 1 saniye sonra gelir; birden çok reklam varsa sırayla. X kapatır; video değişince gider.
  const ads = [...(root.querySelector('[data-reels-kartlar]')?.content.children || [])];
  const seenAds = new Set();
  let adIndex = 0;
  let adTimer = 0;
  const closeAd = () => { window.clearTimeout(adTimer); list.querySelector('[data-reel-kart]')?.remove(); };
  function nextAd() {
    closeAd();
    if (!ads.length) return;
    const reel = active;
    adTimer = window.setTimeout(() => {
      if (reel !== active || document.hidden) return;
      const ad = ads[adIndex % ads.length].cloneNode(true);
      adIndex += 1;
      reel.querySelector('.reel-bilgi').prepend(ad);
      if (seenAds.has(ad.dataset.no)) return;
      seenAds.add(ad.dataset.no); // gösterim, ziyaretçi başına günde bir sayılır; her videoda yeniden bildirmeye gerek yok
      fetch(ad.dataset.reelKart, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' } }).catch(() => {});
    }, 1000);
  }

  // Yorumlar: açık videonun yorumları yandaki (telefonda alttaki) kutuda; video değişince kutu da değişir.
  const panel = root.querySelector('[data-reels-yorum]');
  const box = panel.querySelector('[data-ry-liste]');
  const form = panel.querySelector('[data-ry-form]');
  const commentButton = () => active?.querySelector('[data-reel-yorum]');
  let shown = null; // kutuda yorumları duran düğme

  const request = async (url, options = {}) => {
    // XHR: video yüklenirken yüzde gösterilebilir (fetch bunu bildirmez).
    const response = await new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      xhr.open(options.method || 'GET', url);
      xhr.setRequestHeader('Accept', 'application/json');
      xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]')?.content || '');
      if (options.progress) xhr.upload.addEventListener('progress', event => { if (event.lengthComputable) options.progress(Math.round(event.loaded / event.total * 100)); });
      xhr.addEventListener('load', () => resolve(xhr));
      xhr.addEventListener('error', () => reject(new Error('Bağlantı kurulamadı.')));
      xhr.send(options.body || null);
    });
    let data = {};
    try { data = JSON.parse(response.responseText); } catch (_) { /* boş ya da HTML yanıt */ }
    if (response.status < 200 || response.status > 299) {
      const messages = { 413: 'Video sunucunun kabul ettiğinden büyük.', 401: 'Önce giriş yapmalısın.', 419: 'Oturumun yenilendi. Sayfayı yenileyip tekrar dene.', 429: 'Çok hızlısın. Biraz sonra yeniden dene.' };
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
  // Site güncellenmişse bu sekmenin stili eskidir: yorumlar bozuk görünmesin diye sayfa aynı videoda, yorumlar açık yenilenir.
  const stale = version => {
    if (!version || version === root.dataset.surum || form?.elements.body.value.trim() || form?.elements.video.files.length) return false;
    try {
      if (sessionStorage.getItem('reels-surum') === version) return false; // bir sürüm için bir kez
      sessionStorage.setItem('reels-surum', version);
    } catch (_) { return false; }
    location.replace(`${root.dataset.adres}?r=${encodeURIComponent(active.dataset.reel)}&yorum=1`);
    return true;
  };
  const loadComments = async (button, before) => {
    try {
      const data = await request(button.dataset.reelYorum + (before ? `?once=${before}` : ''));
      if (button !== shown) return;
      box.removeAttribute('aria-busy');
      if (stale(data.surum)) return;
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
        next.addEventListener('click', () => { next.disabled = true; loadComments(button, [...box.querySelectorAll(':scope > [data-ry]')].at(-1).dataset.ry); });
        box.append(next);
      }
    } catch (error) {
      if (button !== shown) return;
      box.removeAttribute('aria-busy');
      if (before) { box.querySelector('.ry-fazla').disabled = false; toast('error', error.message); } else note(error.message);
    }
  };
  // Yanıtlar istenince yüklenir; after verilirse o yanıttan sonrakiler eklenir.
  const loadReplies = async (item, after) => {
    const area = item.querySelector('[data-ry-alt]');
    const button = item.querySelector('[data-ry-yanitlar]');
    const data = await request(`${shown.dataset.reelYorum}?ust=${item.dataset.ry}${after ? `&once=${after}` : ''}`);
    area.querySelector('.ry-fazla')?.remove();
    if (!after) area.replaceChildren();
    area.insertAdjacentHTML('beforeend', data.html);
    if (data.more) {
      const next = document.createElement('button');
      next.type = 'button';
      next.className = 'ry-fazla';
      next.textContent = 'Daha fazla yanıt';
      next.addEventListener('click', () => { next.disabled = true; loadReplies(item, [...area.querySelectorAll('[data-ry]')].at(-1).dataset.ry).catch(error => { next.disabled = false; toast('error', error.message); }); });
      area.append(next);
    }
    area.hidden = false;
    button.setAttribute('aria-expanded', 'true');
    replyLabel(item);
  };
  const replyLabel = (item, change = 0) => {
    const button = item.querySelector('[data-ry-yanitlar]');
    const total = Math.max(0, Number(button.dataset.sayi) + change);
    button.dataset.sayi = total;
    button.hidden = total === 0;
    button.textContent = button.getAttribute('aria-expanded') === 'true' ? 'Yanıtları gizle' : `${total} yanıtı gör`;
  };
  const toggleReplies = async button => {
    const item = button.closest('[data-ry]');
    const area = item.querySelector('[data-ry-alt]');
    if (!area.hidden) { area.hidden = true; button.setAttribute('aria-expanded', 'false'); area.querySelectorAll('video').forEach(video => video.pause()); return replyLabel(item); }
    button.disabled = true;
    try { await loadReplies(item); } catch (error) { toast('error', error.message); } finally { button.disabled = false; }
  };

  // Yanıt modu: kime yanıt verildiği kutunun üstünde yazar; video yalnız yanıta eklenir.
  let replyTo = null;
  const showFile = () => {
    const file = form.elements.video.files[0];
    const row = form.querySelector('[data-ry-dosya]');
    row.hidden = !file;
    if (file) row.querySelector('span').textContent = `${file.name} · ${(file.size / 1048576).toLocaleString('tr-TR', { maximumFractionDigits: 1 })} MB`;
  };
  const setReply = button => {
    if (!form) return;
    const field = form.elements.body;
    replyTo = button ? button.dataset.ryYanitla : null;
    form.querySelector('[data-ry-yanit]').hidden = !button;
    form.querySelector('[data-ry-video-ekle]').hidden = !button;
    field.placeholder = button ? 'Yanıt yaz…' : 'Yorum yaz…';
    form.elements.video.value = '';
    showFile();
    if (!button) return;
    form.querySelector('[data-ry-yanit] span').textContent = `${button.dataset.ad} adlı üyeye yanıt`;
    if (button.dataset.kim && !field.value.trim()) field.value = `${button.dataset.kim} `;
    field.focus({ preventScroll: true });
  };
  form?.elements.video.addEventListener('change', () => {
    const file = form.elements.video.files[0];
    if (file && file.size > 50 * 1048576) { form.elements.video.value = ''; toast('error', 'Video en fazla 50 MB olabilir.'); }
    showFile();
  });
  // Yanıttaki video başlayınca arkadaki reels susar.
  box.addEventListener('play', event => {
    box.querySelectorAll('video').forEach(video => { if (video !== event.target) video.pause(); });
    const current = active && player(active);
    if (current?.tagName === 'VIDEO' && !current.paused) { current.pause(); pauseMark(active, true); }
    else if (current?.tagName === 'IFRAME' && active.dataset.tur === 'youtube') youtube(current, 'pauseVideo');
  }, true);

  const closeComments = () => {
    if (!shown) return;
    setReply(null);
    box.replaceChildren();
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
    if (shown !== button) setReply(null);
    shown = button;
    button.setAttribute('aria-expanded', 'true');
    panel.hidden = false;
    root.querySelector('.reels-perde').hidden = false;
    root.classList.add('yorumda');
    panel.querySelector('[data-ry-sayi]').textContent = button.querySelector('small').textContent;
    box.replaceChildren(root.querySelector('[data-ry-iskelet]').content.cloneNode(true));
    box.setAttribute('aria-busy', 'true');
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
    const file = form.elements.video.files[0];
    if (!button || send.disabled || (!field.value.trim() && !file)) return;
    send.disabled = true;
    const body = new FormData();
    body.set('body', field.value.trim());
    if (replyTo) body.set('parent_id', replyTo);
    if (file) body.set('video', file);
    const fileLabel = form.querySelector('[data-ry-dosya] span');
    try {
      const data = await request(button.dataset.reelYorum, { method: 'POST', body, progress: file && (percent => { fileLabel.textContent = percent < 100 ? `Video yükleniyor… %${percent}` : 'Video işleniyor…'; }) });
      field.value = '';
      setReply(null);
      setCount(button, data.count);
      if (button === shown) {
        const item = data.parent && box.querySelector(`:scope > [data-ry="${data.parent}"]`);
        if (item) {
          replyLabel(item, 1);
          await loadReplies(item);
          const area = item.querySelector('[data-ry-alt]');
          if (!area.querySelector(`[data-ry="${data.id}"]`)) area.insertAdjacentHTML('beforeend', data.html);
          area.querySelector(`[data-ry="${data.id}"]`).scrollIntoView({ block: 'nearest' });
        } else if (!data.parent) {
          box.querySelector('.ry-bos')?.remove();
          const pinned = box.querySelector(':scope > [data-sabit]');
          if (pinned) pinned.insertAdjacentHTML('afterend', data.html); else box.insertAdjacentHTML('afterbegin', data.html);
          box.scrollTop = 0;
        }
      }
    } catch (error) {
      showFile();
      toast('error', error.message);
    } finally {
      send.disabled = false;
    }
  });
  form?.elements.body.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && !phone.matches) { event.preventDefault(); form.requestSubmit(); }
  });
  const removeComment = async remove => {
    const item = remove.closest('[data-ry]');
    const above = item.parentElement.closest('[data-ry]');
    if (!window.confirm(above ? 'Bu yanıt silinsin mi?' : 'Bu yorum yanıtlarıyla birlikte silinsin mi?')) return;
    const button = shown;
    remove.disabled = true;
    try {
      const data = await request(remove.dataset.rySil, { method: 'DELETE' });
      item.remove();
      if (above) replyLabel(above, -1);
      if (replyTo) setReply(null);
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
    if (event.target.closest('[data-reel-kart-kapat]')) return closeAd();
    const talk = event.target.closest('[data-reel-yorum]');
    if (talk) {
      if (talk === shown) return closeComments();
      openComments(talk);
      if (!phone.matches) (form?.elements.body || panel.querySelector('[data-reels-yorum-kapat]')).focus({ preventScroll: true });
      return;
    }
    if (event.target.closest('[data-reels-yorum-kapat]')) return closeComments();
    const answer = event.target.closest('[data-ry-yanitla]');
    if (answer) return setReply(answer);
    if (event.target.closest('[data-ry-vazgec]')) return setReply(null);
    if (event.target.closest('[data-ry-dosya-sil]')) { form.elements.video.value = ''; return showFile(); }
    const more = event.target.closest('[data-ry-yanitlar]');
    if (more) return toggleReplies(more);
    const pin = event.target.closest('[data-ry-sabitle]');
    if (pin) {
      pin.disabled = true;
      try {
        const data = await request(pin.dataset.rySabitle, { method: 'POST' });
        toast('success', data.pinned ? 'Yorum sabitlendi.' : 'Sabitleme kaldırıldı.');
        if (shown) { box.scrollTop = 0; loadComments(shown); }
      } catch (error) { pin.disabled = false; toast('error', error.message); }
      return;
    }
    const trash = event.target.closest('[data-ry-sil]');
    if (trash) return removeComment(trash);
    const exit = event.target.closest('[data-reels-kapat]');
    if (exit) return close(event);
    const step = event.target.closest('[data-reels-git]');
    if (step) return go(Number(step.dataset.reelsGit));
    if (event.target.closest('[data-reel-ses]')) return pressSound(event);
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

  // Yorumdaki tepki kutusu (redesign.js açar): yorum listesi onu kesmesin diye ekrana sabitlenir; liste kayınca kapanır.
  const closePicker = () => { const open = Boolean(root.querySelector('.tepki-sec')); if (open) document.body.click(); return open; };
  let pickerScroll = 0;
  // Esc önce yalnız tepki kutusunu kapatır (ortak betikten önce yakalanır)
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && !event.target.closest?.('.r6-reaction-search') && closePicker()) event.stopImmediatePropagation(); }, true);
  document.addEventListener('click', event => {
    const picker = box.querySelector('.tepki-sec');
    const anchor = event.target.closest?.('.ye-tepki');
    if (!picker || !anchor || !box.contains(anchor)) return;
    pickerScroll = box.scrollTop;
    const at = anchor.getBoundingClientRect();
    const above = at.top - picker.offsetHeight - 8;
    picker.style.position = 'fixed';
    picker.style.left = `${Math.max(8, Math.min(at.left, innerWidth - picker.offsetWidth - 8))}px`;
    picker.style.top = `${above >= 8 ? above : Math.max(8, Math.min(at.bottom + 8, innerHeight - picker.offsetHeight - 8))}px`;
  });
  box.addEventListener('scroll', () => { if (Math.abs(box.scrollTop - pickerScroll) > 24 && box.querySelector('.tepki-sec')) closePicker(); });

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
  // YouTube gibi gömülü oynatıcı engeli bildirmez: sesli başlatmadan önce kısa, sessiz bir kayıtla izin olup olmadığı denenir.
  const askAutoplay = () => {
    if (!frameBlocked) return Promise.resolve();
    const wav = new Uint8Array(844); // 8 kHz, 8 bit, 0,1 saniye sessizlik
    const view = new DataView(wav.buffer);
    [[0, 'RIFF'], [8, 'WAVEfmt '], [36, 'data']].forEach(([at, text]) => [...text].forEach((letter, i) => { wav[at + i] = letter.charCodeAt(0); }));
    [[4, 836], [16, 16], [24, 8000], [28, 8000], [40, 800]].forEach(([at, value]) => view.setUint32(at, value, true));
    [[20, 1], [22, 1], [32, 1], [34, 8]].forEach(([at, value]) => view.setUint16(at, value, true));
    wav.fill(128, 44);
    const address = URL.createObjectURL(new Blob([wav], { type: 'audio/wav' }));
    const test = new Audio(address).play().then(() => { frameBlocked = false; }, () => {}).finally(() => URL.revokeObjectURL(address));
    return Promise.race([test, new Promise(done => { window.setTimeout(done, 400); })]);
  };
  askAutoplay().then(() => reels().forEach(reel => observer.observe(reel)));
})();
