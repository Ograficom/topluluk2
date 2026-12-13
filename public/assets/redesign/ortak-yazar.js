/* Ortak yazarlar (2026-12-08).
 * 1) Yazı başlığındaki yüzlere ya da ad satırına ([data-r6-ortak-ac]) dokununca o yazının "Yazarlar" listesi
 *    (template[data-r6-ortak-liste], redesign/posts/_author.blade.php) tek bir ortak pencerede açılır: bilgisayarda satırın
 *    altında küçük bir pencere, telefonda alttan açılan bir sayfa. Abone ol düğmeleri sitenin kendi aç/kapa formlarıdır
 *    (redesign.js, data-r6-gecis); aynı kişinin başlıktaki düğmesiyle birlikte değişir.
 * 2) Düzenleme penceresindeki ortak yazar bölümü ([data-ortak-yonetim], posts/_ortak-yazarlar.blade.php): davet et ve
 *    kaldır, sayfa yenilenmeden (yazıdaki kaydedilmemiş değişiklikler kaybolmasın diye). */
(() => {
  /* ---------- 1. "Yazarlar" listesi ---------- */
  const telefon = () => matchMedia('(max-width:700px)').matches;
  const paneller = new WeakMap();
  let pencere = null;
  let acan = null;

  function pencereyiKur() {
    if (pencere) return pencere;
    pencere = document.createElement('dialog');
    pencere.className = 'r6-ortak-pencere';
    pencere.setAttribute('aria-label', 'Yazarlar');
    document.body.append(pencere);
    pencere.addEventListener('click', event => {
      if (event.target.closest('[data-r6-ortak-kapat]')) { pencere.close(); return; }
      if (event.target !== pencere) return;
      const r = pencere.getBoundingClientRect();
      if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) pencere.close();
    });
    pencere.addEventListener('close', () => { acan?.focus({preventScroll: true}); acan = null; });
    return pencere;
  }

  // Aynı kişinin sayfadaki öteki abone formuyla (yazının başlığındaki) durumu eşitle.
  function esitle(form) {
    const es = Array.from(document.querySelectorAll('form[data-r6-gecis]'))
      .find(peer => peer !== form && !pencere?.contains(peer) && peer.action === form.action && peer.dataset.r6Alan === form.dataset.r6Alan);
    if (!es || es.dataset.r6Durum === form.dataset.r6Durum) return;
    const acik = es.dataset.r6Durum === '1';
    form.dataset.r6Durum = acik ? '1' : '0';
    const dugme = form.querySelector('button');
    if (!dugme) return;
    dugme.classList.toggle('oldu', acik);
    dugme.setAttribute('aria-pressed', String(acik));
    const yazi = dugme.querySelector('.yazi-t');
    if (yazi) yazi.textContent = acik ? form.dataset.r6Acik : form.dataset.r6Kapali;
  }

  function konumla(tetik) {
    pencere.style.left = pencere.style.top = '';
    if (telefon()) return;
    const r = tetik.getBoundingClientRect();
    const g = pencere.offsetWidth, y = pencere.offsetHeight;
    const sol = Math.max(8, Math.min(r.left - 6, innerWidth - g - 8));
    let ust = r.bottom + 8;
    if (ust + y > innerHeight - 8 && r.top - y - 8 > 8) ust = r.top - y - 8;
    pencere.style.left = sol + 'px';
    pencere.style.top = Math.max(8, ust) + 'px';
  }

  function ac(tetik) {
    const sablon = tetik.closest('.yazar')?.querySelector('template[data-r6-ortak-liste]');
    if (!sablon) return;
    pencereyiKur();
    if (pencere.open) pencere.close();
    let panel = paneller.get(sablon);
    if (!panel) {
      panel = document.createElement('div');
      panel.append(sablon.content.cloneNode(true));
      paneller.set(sablon, panel);
    }
    pencere.replaceChildren(panel);
    panel.querySelectorAll('form[data-r6-gecis]').forEach(esitle);
    acan = tetik;
    if (telefon()) pencere.showModal();
    else { pencere.show(); konumla(tetik); pencere.querySelector('[data-r6-ortak-kapat]')?.focus({preventScroll: true}); }
  }

  document.addEventListener('click', event => {
    const tetik = event.target.closest('[data-r6-ortak-ac]');
    if (tetik) { event.preventDefault(); ac(tetik); return; }
    // Bilgisayarda pencere modal değil: dışarı tıklayınca kapanır.
    if (pencere?.open && !telefon() && !pencere.contains(event.target)) pencere.close();
  });
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && pencere?.open) pencere.close(); });
  addEventListener('scroll', () => { if (pencere?.open && !telefon()) pencere.close(); }, {passive: true});
  addEventListener('resize', () => { if (pencere?.open) pencere.close(); });

  /* ---------- 2. Düzenleme penceresinde ortak yazar yönetimi ---------- */
  document.addEventListener('click', async event => {
    const dugme = event.target.closest('[data-ortak-davet], [data-ortak-kaldir]');
    if (!dugme) return;
    const kutu = dugme.closest('[data-ortak-yonetim]');
    if (!kutu) return;
    event.preventDefault();
    const hata = kutu.querySelector('[data-ortak-hata]');
    const girdi = kutu.querySelector('[data-ortak-girdi]');
    const davet = dugme.hasAttribute('data-ortak-davet');
    if (davet && !girdi.value.trim()) { girdi.focus(); return; }
    const basliklar = {'Accept': 'application/json', 'X-CSRF-TOKEN': kutu.dataset.ortakToken, 'X-Requested-With': 'XMLHttpRequest'};
    if (davet) basliklar['Content-Type'] = 'application/json';
    dugme.disabled = true;
    hata.hidden = true;
    try {
      const yanit = await fetch(davet ? kutu.dataset.ortakDavetUrl : dugme.dataset.ortakKaldir, {
        method: davet ? 'POST' : 'DELETE', credentials: 'same-origin', headers: basliklar,
        body: davet ? JSON.stringify({collaborators: girdi.value.trim()}) : undefined,
      });
      const veri = await yanit.json().catch(() => ({}));
      if (!yanit.ok) {
        hata.textContent = veri.errors?.collaborators?.[0] || veri.message || 'İşlem yapılamadı, tekrar dene.';
        hata.hidden = false;
        return;
      }
      const yeni = document.createElement('div');
      yeni.innerHTML = veri.html || '';
      const yeniKutu = yeni.querySelector('[data-ortak-yonetim]');
      if (yeniKutu) kutu.replaceWith(yeniKutu);
      window.ografiToast?.success?.(veri.message || (davet ? 'Davet gönderildi.' : 'Ortak yazar kaldırıldı.'));
      if (davet) (yeniKutu || kutu).querySelector('[data-ortak-girdi]')?.focus();
    } catch (_) {
      hata.textContent = 'Bağlantı kurulamadı, tekrar dene.';
      hata.hidden = false;
    } finally {
      dugme.disabled = false;
    }
  });
  // Rol (Editör / Katkıcı): seçince kaydedilir, liste yeniden çizilir.
  document.addEventListener('change', async event => {
    const secim = event.target.closest?.('[data-ortak-rol]');
    if (!secim) return;
    const kutu = secim.closest('[data-ortak-yonetim]');
    if (!kutu) return;
    const hata = kutu.querySelector('[data-ortak-hata]');
    secim.disabled = true;
    if (hata) hata.hidden = true;
    try {
      const yanit = await fetch(secim.dataset.ortakRol, {
        method: 'POST', credentials: 'same-origin',
        headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': kutu.dataset.ortakToken, 'X-Requested-With': 'XMLHttpRequest'},
        body: JSON.stringify({role: secim.value}),
      });
      const veri = await yanit.json().catch(() => ({}));
      if (!yanit.ok) throw new Error(veri.message || 'Rol değiştirilemedi.');
      const yeni = document.createElement('div');
      yeni.innerHTML = veri.html || '';
      const yeniKutu = yeni.querySelector('[data-ortak-yonetim]');
      if (yeniKutu) kutu.replaceWith(yeniKutu);
      window.ografiToast?.success?.(veri.message || 'Rol güncellendi.');
    } catch (hataNesnesi) {
      if (hata) { hata.textContent = hataNesnesi.message || 'Bağlantı kurulamadı, tekrar dene.'; hata.hidden = false; }
      secim.disabled = false;
    }
  });
  // Davet kutusunda Enter, yazıyı kaydetmesin, davet etsin.
  document.addEventListener('keydown', event => {
    const girdi = event.target.closest?.('[data-ortak-girdi]');
    if (!girdi || event.key !== 'Enter' || event.isComposing) return;
    if (document.querySelector('.coauthor-suggestions:not([hidden])')) return; // öneri listesi açıkken seçim için
    event.preventDefault();
    girdi.closest('[data-ortak-yonetim]')?.querySelector('[data-ortak-davet]')?.click();
  });
})();
