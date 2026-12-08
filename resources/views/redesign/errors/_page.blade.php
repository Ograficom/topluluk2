{{-- Hata sayfası (yeni tasarım). Kendi başına durur: veritabanına bakmaz, sunucu sorunu (502) varken de açılır. --}}
@php
    $r6Icon = ['404' => 'search-x', '419' => 'clock', '502' => 'cloud-off'][(string) $code] ?? 'circle-alert';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-tasarim="yeni">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $code }} — OgraFi</title>
    <script>
        (() => {
            const root = document.documentElement;
            let theme = null;
            try { theme = localStorage.getItem('theme'); } catch (error) {}
            if (theme !== 'light' && theme !== 'dark') theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            root.dataset.theme = theme;
            root.style.colorScheme = theme;
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('assets/redesign/redesign.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/redesign/redesign-pages.css') }}?v={{ @filemtime(public_path('assets/redesign/redesign-pages.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/redesign/redesign-overrides.css') }}?v={{ @filemtime(public_path('assets/redesign/redesign-overrides.css')) }}">
</head>
<body class="r6">
    <header class="ust"><div class="ust-ic" style="display:flex;justify-content:center">
        <a href="{{ url('/') }}" class="logo" style="margin:0" aria-label="OgraFi ana sayfa"><img src="{{ url('/site-branding/logo') }}" alt="" width="27" height="27" style="object-fit:contain" onerror="this.onerror=null;this.src='{{ asset('assets/img/meta/logo.svg') }}';"><span class="logo-text">OgraFi</span></a>
    </div></header>
    <div class="duzen tek orta">
        <main class="akis">
            <section class="kart hata-k">
                <span class="ikon-b"><x-redesign.icon :name="$r6Icon" /></span>
                <div class="kod-n">{{ $code }}</div>
                <h1>{{ $heading }}</h1>
                <p>{{ $description }}</p>
                <div class="dug-sira">
                    @if (!empty($secondaryUrl) && !empty($secondaryLabel))
                        <a class="gri b" href="{{ $secondaryUrl }}">{{ $secondaryLabel }}</a>
                    @endif
                    <a class="mavi b" href="{{ $primaryUrl }}">{{ $primaryLabel }}</a>
                </div>
                <div class="sis">OgraFi · Sistem bildirimi · Fikirlerin ve topluluğun buluşma noktası</div>
            </section>
        </main>
    </div>
</body>
</html>
