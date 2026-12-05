{{--
    Çevrimdışı sayfası (yeni tasarım, tasarım 6'nın cevrimdisi.html'i). Eskisi gibi kendi başına duran bir sayfa: service worker
    (public/sw.js) bunu önbelleğe alır ve bağlantı yokken gösterir, bu yüzden veritabanına ve oturuma bağlı bir parça yok.
    Başlık ve mesaj yönetim panelinin PWA ayarlarından ($settings). "Hızlı not al" çevrimdışı da açılan /pwa/notes'a gider;
    bağlantı gelince sayfa kendiliğinden yenilenir. Stil dosyası açılamazsa (önbellekte yoksa) simgeler yine küçük kalır.
--}}
@php
    $r6Marka = filled($settings?->brand_name) ? $settings->brand_name : 'OgraFi';
    $r6Ad = $settings?->pwa_name ?? 'OgraFi';
    $r6Baslik = $settings?->pwa_offline_title ?? 'İnternet bağlantısı yok';
    $r6Mesaj = $settings?->pwa_offline_message ?? 'Bağlantın yeniden geldiğinde sayfayı yenileyebilirsin.';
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
    <title>{{ $r6Baslik }} — {{ $r6Ad }}</title>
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
    <div class="duzen tek">
        <main class="akis" id="icerik">
            <section class="kart hata-k cevrim-k">
                <span class="ikon-b"><x-redesign.icon name="wifi-off" /></span>
                <h1>{{ $r6Baslik }}</h1>
                <p>{{ $r6Mesaj }}</p>
                <div class="dug-sira">
                    <a class="gri b" href="{{ route('pwa.notes', [], false) }}"><x-redesign.icon name="notebook-pen" />Hızlı not al</a>
                    <button type="button" class="mavi b" onclick="window.location.reload()"><x-redesign.icon name="refresh-cw" />Yeniden dene</button>
                </div>
                <div class="sis">Hızlı notların bu cihazda saklanır, bağlantı yokken de açılır.</div>
            </section>
        </main>
    </div>
    <script>
        // Bağlantı geri gelince açılmak istenen sayfa yeniden denenir.
        window.addEventListener('online', () => window.location.reload());
    </script>
</body>
</html>
