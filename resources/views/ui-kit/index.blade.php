<!doctype html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>Ografi UI Kit — Bileşen kütüphanesi</title>
    <script>
        (() => {
            let theme;
            try { theme = localStorage.getItem('theme'); } catch (_) {}
            if (theme !== 'light' && theme !== 'dark') theme = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.dataset.theme = theme;
            document.documentElement.dataset.bsTheme = theme;
            document.documentElement.style.colorScheme = theme;
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('assets/css/kit.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/ografi-ui.css') }}?v=2">
    <script src="{{ asset('assets/js/ografi-ui.js') }}?v=2" defer></script>
</head>
<body>
<main class="oui" data-oui-demo>
<div class="oui-shell">
    <header class="oui-top">
        <a class="oui-brand" href="{{ url('/') }}"><span class="oui-brand-mark">O</span> Ografi <small>Design system</small></a>
        <div class="oui-row">
            <x-ografi-ui.button variant="secondary" data-oui-open="oui-search-dialog"><x-repost-icon name="search" size="18"/> Ara <kbd>Ctrl K</kbd></x-ografi-ui.button>
            <x-ografi-ui.button variant="secondary" data-oui-theme aria-pressed="false">☾ Koyu tema</x-ografi-ui.button>
        </div>
    </header>
    <section class="oui-hero">
        <div>
            <span class="oui-badge oui-badge--blue">DESIGN SYSTEM / V2.0</span>
            <h1>Ografi UI Kit</h1>
            <p class="oui-muted">Sosyal ağ deneyimleri için etkileşimli tasarım sistemi. Bileşenleri keşfet, farklı cihaz boyutlarında dene ve Blade kodlarını kullan.</p>
            <p><small>Bu katalogdaki veriler örnektir; gerçek kullanıcı, gönderi veya bildirim işlemi yapılmaz.</small></p>
        </div>
        <div class="oui-hero-stats">
            <div><strong>19</strong><small>Bileşen örneği</small></div>
            <div><strong>2</strong><small>Renk modu</small></div>
            <div><strong>6</strong><small>Kategori</small></div>
        </div>
    </section>
    <div class="oui-catalog" data-oui-catalog>
        <aside class="oui-sidebar">
            <span class="oui-kicker">BİLEŞEN KÜTÜPHANESİ</span>
            <input type="search" class="oui-input" data-oui-catalog-search placeholder="Bileşen ara..." aria-label="Katalogda ara">
            <nav class="oui-sidebar-nav" aria-label="Bileşen kategorileri">
                @foreach (['all'=>'Tüm bileşenler','foundation'=>'Temel tasarım','social'=>'Sosyal ağ','forms'=>'Formlar ve medya','navigation'=>'Gezinme','feedback'=>'Geri bildirim','loading'=>'Yükleniyor'] as $key=>$label)
                    <button type="button" class="oui-side-link" data-oui-filter="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><span class="oui-mini-dot"></span>{{ $label }}<small></small></button>
                @endforeach
            </nav>
            <small>Ografi · Blade / CSS / JS</small>
        </aside>
        <section>
        <div class="oui-catalog-heading"><h2>Bileşen galerisi</h2><small data-oui-catalog-count aria-live="polite">19 bileşen</small></div>
        <div class="oui-grid">
            @include('ui-kit.advanced')

        <x-ografi-ui.card heading="Gönderi oluşturucu" data-oui-category="social" data-oui-title="Gönderi oluşturucu">
            <div class="oui-row">
                <span class="oui-avatar" aria-hidden="true">O</span>
                <x-ografi-ui.button class="oui-grow" variant="secondary" data-oui-open="oui-composer">Bir şeyler yaz...</x-ografi-ui.button>
            </div>
            <hr class="oui-rule">
            <div class="oui-row">
                <x-ografi-ui.button variant="ghost" data-oui-open="oui-composer">＋ Yeni gönderi</x-ografi-ui.button>
                <x-ografi-ui.button variant="ghost" data-oui-open="oui-sheet">☷ İşlemler</x-ografi-ui.button>
            </div>
        </x-ografi-ui.card>
        <x-ografi-ui.card heading="Gönderi kartı" data-oui-category="social" data-oui-title="Gönderi kartı">
            <div class="oui-row">
                <span class="oui-avatar" aria-hidden="true">O</span>
                <div class="oui-grow">
                    <h3>Ografi <span class="oui-badge oui-badge--blue">✓</span></h3>
                    <small>Örnek gönderi · Şimdi</small>
                </div>
                <x-ografi-ui.button variant="ghost" class="oui-icon-btn" aria-label="Gönderi işlemleri" data-oui-open="oui-sheet">•••</x-ografi-ui.button>
            </div>
            <p data-oui-post-preview>Gerçekleşmiş Hayaller. Birlikte keşfet, paylaş ve üret.</p>
            <div class="oui-media" aria-label="Örnek medya alanı"><div><strong>ografi.</strong><br><small>Gerçekleşmiş Hayaller</small></div></div>
            <hr class="oui-rule">
            <div class="oui-row">
                <x-ografi-ui.button variant="secondary" aria-pressed="false" data-oui-toggle="Gönderi beğenildi.">♡ <span data-oui-count>24</span></x-ografi-ui.button>
                <x-ografi-ui.button variant="secondary" data-oui-open="oui-sheet">↗ Paylaş</x-ografi-ui.button>
                <x-ografi-ui.button variant="secondary" aria-pressed="false" data-oui-toggle="Gönderi kaydedildi.">☆ Kaydet</x-ografi-ui.button>
            </div>
        </x-ografi-ui.card>
        <x-ografi-ui.card data-oui-category="feedback" data-oui-title="Bildirim merkezi">
            <div class="oui-row oui-between">
                <h2>Bildirim merkezi</h2>
                <span class="oui-badge oui-badge--blue" data-oui-notification-count>2 yeni</span>
            </div>
            <div class="oui-notice"><span class="oui-avatar oui-avatar--small" aria-hidden="true">A</span><div class="oui-grow"><h3>Yeni takipçi</h3><small>Bir üye seni takip etti · Şimdi</small></div><span class="oui-dot" data-oui-unread aria-label="Okunmadı"></span></div>
            <div class="oui-notice"><span class="oui-avatar oui-avatar--small" aria-hidden="true">♡</span><div class="oui-grow"><h3>Yeni beğeni</h3><small>Gönderin beğenildi · 5 dk önce</small></div><span class="oui-dot" data-oui-unread aria-label="Okunmadı"></span></div>
            <x-ografi-ui.button variant="secondary" data-oui-read>Tümünü okundu işaretle</x-ografi-ui.button>
        </x-ografi-ui.card>
        <x-ografi-ui.card heading="Etiket yöneticisi" data-oui-category="forms" data-oui-title="Etiket yöneticisi">
            <p class="oui-muted">Etiket yaz ve Enter tuşuna bas.</p>
            <form class="oui-row" data-oui-tag-form>
                <div class="oui-grow"><input class="oui-input" data-oui-tag-input aria-label="Yeni etiket" placeholder="Örn. Türk tarihi" maxlength="40" required></div>
                <x-ografi-ui.button type="submit">Ekle</x-ografi-ui.button>
            </form>
            <div class="oui-row" data-oui-tags aria-live="polite"></div>
            <div class="oui-row"><span class="oui-badge oui-badge--blue">#ografi</span><small>Örnek etiket stili</small></div>
        </x-ografi-ui.card>
        <x-ografi-ui.card heading="Sekmeler" data-oui-category="navigation" data-oui-title="Sekmeler">
            <div class="oui-tabs" role="tablist" aria-label="İçerik türü">
                <x-ografi-ui.button variant="ghost" role="tab" id="oui-tab-all" aria-controls="oui-panel-all" aria-selected="true">Tümü</x-ografi-ui.button>
                <x-ografi-ui.button variant="ghost" role="tab" id="oui-tab-posts" aria-controls="oui-panel-posts" aria-selected="false" tabindex="-1">Yazılar</x-ografi-ui.button>
                <x-ografi-ui.button variant="ghost" role="tab" id="oui-tab-media" aria-controls="oui-panel-media" aria-selected="false" tabindex="-1">Medya</x-ografi-ui.button>
            </div>
            <div id="oui-panel-all" role="tabpanel" aria-labelledby="oui-tab-all" tabindex="0"><p>Topluluğun tüm içeriklerini keşfet.</p></div>
            <div id="oui-panel-posts" role="tabpanel" aria-labelledby="oui-tab-posts" tabindex="0" hidden><p>Makale ve yazıların örnek görünümü.</p></div>
            <div id="oui-panel-media" role="tabpanel" aria-labelledby="oui-tab-media" tabindex="0" hidden><div class="oui-media">Fotoğraf ve video alanı</div></div>
        </x-ografi-ui.card>
        <x-ografi-ui.card heading="Gelişmiş arama" data-oui-category="navigation" data-oui-title="Gelişmiş arama">
            <input type="search" class="oui-input" data-oui-search aria-label="Örnek içeriklerde ara" placeholder="Kullanıcı, yazı veya etiket ara">
            <div class="oui-notice" data-oui-search-item><span class="oui-avatar oui-avatar--small" aria-hidden="true">O</span><div><h3>Ografi</h3><small>Kullanıcı</small></div></div>
            <div class="oui-notice" data-oui-search-item><span class="oui-avatar oui-avatar--small" aria-hidden="true">Y</span><div><h3>Türk tarihi</h3><small>Yazı</small></div></div>
            <div class="oui-notice" data-oui-search-item><span class="oui-avatar oui-avatar--small" aria-hidden="true">#</span><div><h3>#fotoğraf</h3><small>Etiket</small></div></div>
            <p data-oui-empty hidden class="oui-muted">Sonuç bulunamadı.</p>
        </x-ografi-ui.card>
        <x-ografi-ui.card heading="Butonlar ve geri bildirim" data-oui-category="foundation" data-oui-title="Butonlar ve geri bildirim">
            <div class="oui-row">
                <x-ografi-ui.button data-oui-notify="İşlem başarıyla tamamlandı.">Birincil</x-ografi-ui.button>
                <x-ografi-ui.button variant="secondary" data-oui-open="oui-sheet">İkincil</x-ografi-ui.button>
                <x-ografi-ui.button variant="ghost" data-oui-notify="Örnek bilgi mesajı.">Sade</x-ografi-ui.button>
                <x-ografi-ui.button disabled>Pasif</x-ografi-ui.button>
            </div>
            <div class="oui-row"><span class="oui-badge">Taslak</span><span class="oui-badge oui-badge--blue">Yeni</span></div>
            <p class="oui-muted">Butonlarla örnek toast ve işlem menüsünü deneyebilirsin.</p>
        </x-ografi-ui.card>
        <x-ografi-ui.card heading="Yükleniyor animasyonu" data-oui-category="loading" data-oui-title="Yükleniyor animasyonu">
            <div class="oui-stack" role="status" aria-label="Örnek yükleniyor görünümü">
                <div class="oui-row" aria-hidden="true"><span class="oui-avatar"></span><div class="oui-grow oui-stack"><div class="oui-skeleton oui-skeleton--short"></div><div class="oui-skeleton"></div></div></div>
                <div class="oui-skeleton oui-skeleton--media" aria-hidden="true"></div>
                <div class="oui-skeleton oui-skeleton--short" aria-hidden="true"></div>
            </div>
        </x-ografi-ui.card>
        <x-ografi-ui.card heading="Mobil gezinme" data-oui-category="navigation" data-oui-title="Mobil gezinme">
            <nav class="oui-nav" aria-label="Örnek mobil menü">
                @foreach (['Ana sayfa' => '⌂', 'Keşfet' => '⌕', 'Bildirim' => '♧', 'Profil' => '◎'] as $label => $symbol)
                    <x-ografi-ui.button variant="ghost" data-oui-nav aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><span aria-hidden="true">{{ $symbol }}</span><span>{{ $label }}</span></x-ografi-ui.button>
                @endforeach
            </nav>
            <p class="oui-muted" aria-live="polite">Seçili: <span data-oui-nav-label>Ana sayfa</span></p>
        </x-ografi-ui.card>
        <x-ografi-ui.card heading="Profil önizleme" data-oui-category="social" data-oui-title="Profil önizleme">
            <div class="oui-row"><span class="oui-avatar" aria-hidden="true">O</span><div class="oui-grow"><h3>Ografi</h3><small>Gerçekleşmiş Hayaller</small></div><x-ografi-ui.button aria-pressed="false" data-oui-toggle="Örnek takip işlemi.">Takip et</x-ografi-ui.button></div>
            <div class="oui-row"><span class="oui-badge">128 takipçi</span><span class="oui-badge">42 gönderi</span></div>
        </x-ografi-ui.card>
            <p class="oui-empty-catalog" data-oui-catalog-empty hidden>Aramana uygun bileşen bulunamadı.</p>
        </div>
        </section>
    </div>
    @include('ui-kit.dialogs')
    <dialog class="oui-dialog" id="oui-composer" aria-labelledby="oui-composer-title">
        <form class="oui-stack" data-oui-composer>
            <div class="oui-row oui-between"><h2 id="oui-composer-title">Yeni gönderi</h2><x-ografi-ui.button variant="ghost" data-oui-close aria-label="Kapat">×</x-ografi-ui.button></div>
            <label for="oui-post-text">Gönderi metni</label>
            <textarea class="oui-input" id="oui-post-text" data-oui-post-text maxlength="500" required placeholder="Neler düşünüyorsun?"></textarea>
            <small>Yalnızca bu sayfadaki örnek kart güncellenir.</small>
            <x-ografi-ui.button type="submit">Önizlemeyi güncelle</x-ografi-ui.button>
        </form>
    </dialog>
    <dialog class="oui-dialog oui-dialog--sheet" id="oui-sheet" aria-labelledby="oui-sheet-title">
        <div class="oui-stack">
            <div class="oui-row oui-between"><h2 id="oui-sheet-title">Gönderi işlemleri</h2><x-ografi-ui.button variant="ghost" data-oui-close aria-label="Kapat">×</x-ografi-ui.button></div>
            <x-ografi-ui.button variant="secondary" data-oui-notify="Örnek paylaşım seçildi." data-oui-close>↗ Paylaş</x-ografi-ui.button>
            <x-ografi-ui.button variant="secondary" data-oui-notify="Örnek yeniden paylaşım seçildi." data-oui-close>↻ Yeniden paylaş</x-ografi-ui.button>
            <x-ografi-ui.button variant="secondary" data-oui-notify="Örnek alıntı seçildi." data-oui-close>“ Alıntıla</x-ografi-ui.button>
        </div>
    </dialog>
    <div class="oui-toast" role="status" data-oui-toast hidden></div>
</div>
</main>
</body>
</html>
