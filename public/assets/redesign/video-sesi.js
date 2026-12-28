/* Başka bir videonun sesini kullanan videolar (akış ve yazı sayfası): videonun kendi sesi susturulur, seçilen ses onunla birlikte çalar. */
(() => {
  let context = null;
  const attach = video => {
    if (video.dataset.sesHazir) return;
    video.dataset.sesHazir = '1';
    // Kendi sesi sıfıra indirilmiş bir yoldan geçer; böylece oynatıcının ses düğmesi çalışmaya devam eder ve yeni sesi yönetir.
    try {
      context ||= new (window.AudioContext || window.webkitAudioContext)();
      const gain = context.createGain();
      gain.gain.value = 0;
      context.createMediaElementSource(video).connect(gain).connect(context.destination); // hiçbir yere bağlanmazsa video ilerlemez
      context.resume?.();
    } catch (_) { video.muted = true; }
    const url = video.dataset.ses;
    if (!url) return;
    const audio = new Audio(url);
    audio.loop = true;
    const level = () => { audio.volume = video.volume; audio.muted = video.muted; };
    const align = () => { if (audio.duration) audio.currentTime = video.currentTime % audio.duration; };
    level();
    video.addEventListener('volumechange', level);
    video.addEventListener('seeked', align);
    video.addEventListener('ratechange', () => { audio.playbackRate = video.playbackRate; });
    video.addEventListener('playing', () => { align(); audio.play().catch(() => {}); });
    ['pause', 'waiting', 'ended', 'emptied'].forEach(name => video.addEventListener(name, () => audio.pause()));
    if (!video.paused) audio.play().catch(() => {});
  };
  document.addEventListener('play', event => { if (event.target.matches?.('video[data-ses]')) attach(event.target); }, true);
})();
