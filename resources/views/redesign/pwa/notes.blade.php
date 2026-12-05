{{--
    Hızlı not (yeni tasarım, tasarım 6'nın not.html'i). Eskisi gibi kendi başına duran bir sayfa: not yalnız bu cihazın
    tarayıcısında (localStorage, aynı anahtar "ografi:pwa:local-note:v1") saklanır, sunucuya gitmez; service worker
    (public/sw.js) sayfayı önbelleğe alır, bağlantı yokken de açılır. Uygulama bildirimindeki new_note_url burasıdır.
--}}
@php
    $r6Ayar = \App\Models\SiteSetting::current();
    $r6Marka = filled($r6Ayar?->brand_name) ? $r6Ayar->brand_name : 'OgraFi';
    $r6Tema = auth()->user()?->theme;
    $r6Tema = in_array($r6Tema, ['light', 'dark', 'system'], true) ? $r6Tema : null;
@endphp
<!DOCTYPE html>
<html lang="tr" data-tasarim="yeni" @if ($r6Tema) data-tema-kayit="{{ $r6Tema }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#D9F0FF" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#26282B" media="(prefers-color-scheme: dark)">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>Hızlı not — {{ $r6Marka }}</title>
    <script>
        (() => {
            const root = document.documentElement;
            const saved = root.dataset.temaKayit;
            let theme = null;
            if (saved === 'light' || saved === 'dark') {
                theme = saved;
            } else if (saved !== 'system') {
                try { theme = localStorage.getItem('theme'); } catch (error) { theme = null; }
            }
            if (theme !== 'light' && theme !== 'dark') theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            root.dataset.theme = theme;
            root.style.colorScheme = theme;
        })();
    </script>
    <style>body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}svg.i{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:1.75;stroke-linecap:round;stroke-linejoin:round}</style>
    <link rel="stylesheet" href="{{ asset('assets/redesign/redesign.css') }}?v={{ @filemtime(public_path('assets/redesign/redesign.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/redesign/redesign-pages.css') }}?v={{ @filemtime(public_path('assets/redesign/redesign-pages.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/redesign/redesign-overrides.css') }}?v={{ @filemtime(public_path('assets/redesign/redesign-overrides.css')) }}">
</head>
<body class="r6">
    <header class="ust">
        <div class="ust-ic">
            <a href="{{ url('/') }}" class="logo" aria-label="{{ $r6Marka }} ana sayfa"><img src="{{ asset('assets/img/meta/logo.svg') }}" alt="" width="27" height="27"><span class="logo-text">{{ $r6Marka }}</span></a>
        </div>
    </header>
    <div class="duzen tek orta">
        <main class="akis" id="icerik">
            <section class="kart bolum-k not-k">
                <a class="geri-l" href="/"><x-redesign.icon name="arrow-left" />{{ $r6Marka }}</a>
                <h1>Hızlı not</h1>
                <p class="acik">Notun sadece bu cihazdaki tarayıcıda saklanır. Hesabına aktarılmaz; ortak cihazlarda özel bilgi yazma.</p>
                <div class="alan">
                    <label class="et" for="note">Notun</label>
                    <textarea class="girdi" id="note" maxlength="20000" rows="10" placeholder="Aklındakileri yaz..."></textarea>
                </div>
                <div class="dug-sira">
                    <span class="kayit-y ilk" role="status" aria-live="polite"><x-redesign.icon name="circle-check" data-not-ok hidden /><span id="status"></span></span>
                    <button type="button" class="gri b kirmizi" id="clear"><x-redesign.icon name="trash-2" />Notu sil</button>
                    <button type="button" class="mavi b" id="save"><x-redesign.icon name="save" />Notu kaydet</button>
                </div>
            </section>
        </main>
    </div>
    <script>
        (() => {
            const key = 'ografi:pwa:local-note:v1';
            const note = document.getElementById('note'), status = document.getElementById('status');
            const ok = document.querySelector('[data-not-ok]');
            const show = (message, saved = false) => {
                status.textContent = message;
                if (ok) ok.toggleAttribute('hidden', !saved); // svg'de hidden özelliği yok, öznitelik değişir
            };
            try { note.value = localStorage.getItem(key) || ''; } catch (_) {}
            document.getElementById('save').addEventListener('click', () => {
                try {
                    localStorage.setItem(key, note.value);
                    show('Not bu cihazda kaydedildi · ' + new Date().toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' }), true);
                } catch (_) { show('Not kaydedilemedi. Tarayıcı depolamasını kontrol et.'); }
            });
            document.getElementById('clear').addEventListener('click', () => {
                if (!confirm('Bu cihazdaki not silinsin mi?')) return;
                try { localStorage.removeItem(key); note.value = ''; show('Not silindi.'); }
                catch (_) { show('Not silinemedi.'); }
            });
        })();
    </script>
</body>
</html>
