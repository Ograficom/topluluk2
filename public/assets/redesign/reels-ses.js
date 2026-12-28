/* Reels ses sayfası: sesi dinleme, seçilen videoyu bu sesle önizleme, yükleme yüzdesi. */
(() => {
  const disc = document.querySelector('[data-rs-dinle]');
  if (!disc) return;
  const audio = new Audio();
  audio.preload = 'none';
  audio.loop = true;
  audio.src = disc.dataset.rsDinle;
  const form = document.querySelector('[data-rs-form]');
  const preview = form?.querySelector('[data-rs-onizleme]');
  const paint = () => {
    disc.setAttribute('aria-pressed', String(!audio.paused));
    disc.setAttribute('aria-label', audio.paused ? 'Sesi dinle' : 'Sesi durdur');
  };
  const both = on => {
    if (!on) { audio.pause(); preview?.pause(); return; }
    if (preview && !preview.hidden) { preview.currentTime = 0; audio.currentTime = 0; preview.play().catch(() => {}); }
    audio.play().catch(() => window.ografiToast?.('Ses çalınamadı.', { type: 'error' }));
  };
  audio.addEventListener('play', paint);
  audio.addEventListener('pause', paint);
  disc.addEventListener('click', () => both(audio.paused));

  const opener = document.querySelector('[data-rs-ac]');
  opener?.addEventListener('click', () => {
    form.hidden = !form.hidden;
    opener.setAttribute('aria-expanded', String(!form.hidden));
    if (!form.hidden) form.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  });
  if (!form) return;

  const file = form.elements.video_file;
  const error = form.querySelector('[data-rs-hata]');
  const fail = message => { error.textContent = message; error.hidden = !message; };
  let address = '';
  file.addEventListener('change', () => {
    let chosen = file.files[0];
    fail('');
    if (chosen && chosen.size > 100 * 1048576) { file.value = ''; chosen = null; fail('Video en fazla 100 MB olabilir.'); }
    if (address) URL.revokeObjectURL(address);
    address = chosen ? URL.createObjectURL(chosen) : '';
    form.querySelector('[data-rs-dosya-ad]').textContent = chosen ? chosen.name : 'Video seç';
    preview.hidden = !chosen;
    if (chosen) { preview.src = address; both(true); } else { preview.removeAttribute('src'); both(false); }
  });
  preview.addEventListener('click', () => both(audio.paused));

  form.addEventListener('submit', event => {
    event.preventDefault();
    const button = form.querySelector('[type=submit]');
    const label = form.querySelector('[data-rs-gonder]');
    if (button.disabled) return;
    fail('');
    button.disabled = true;
    const done = message => { button.disabled = false; label.textContent = 'Paylaş'; fail(message); };
    const xhr = new XMLHttpRequest();
    xhr.open('POST', form.action);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.upload.addEventListener('progress', e => { if (e.lengthComputable) label.textContent = e.loaded < e.total ? `Yükleniyor… %${Math.round(e.loaded / e.total * 100)}` : 'Hazırlanıyor…'; });
    xhr.addEventListener('error', () => done('Bağlantı kurulamadı.'));
    xhr.addEventListener('load', () => {
      let data = {};
      try { data = JSON.parse(xhr.responseText); } catch (_) { /* HTML yanıt */ }
      if (xhr.status === 201 && data.redirect) { location.href = data.redirect; return; }
      const messages = { 403: 'E-posta adresini doğrulamalısın ya da bu ses artık kullanılamıyor.', 404: 'Bu ses kaldırılmış.', 413: 'Video sunucunun kabul ettiğinden büyük.', 419: 'Oturumun yenilendi. Sayfayı yenileyip tekrar dene.', 429: 'Çok hızlısın. Biraz sonra yeniden dene.' };
      done(messages[xhr.status] || (xhr.status === 422 && (Object.values(data.errors || {})[0]?.[0] || data.message)) || 'Video paylaşılamadı.');
    });
    xhr.send(new FormData(form));
  });
})();
