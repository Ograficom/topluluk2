<section class="oui-showcase oui-card" data-oui-category="social" data-oui-title="Sosyal akış gönderi profil mobil önizleme">
    <div class="oui-row oui-between">
        <div><span class="oui-kicker">APP PATTERNS / 01</span><h2>Topluluk akışı</h2><p class="oui-muted">Masaüstü ve mobil görünümde canlı örnek.</p></div>
        <div class="oui-device-switch" aria-label="Önizleme boyutu">
            <button type="button" class="oui-btn oui-btn--secondary" data-oui-device="desktop" aria-pressed="true">Masaüstü</button>
            <button type="button" class="oui-btn oui-btn--secondary" data-oui-device="mobile" aria-pressed="false">Mobil</button>
        </div>
    </div>
    <div class="oui-appframe" data-oui-appframe>
        <div class="oui-appbar">
            <strong class="oui-brand">ografi.</strong><span class="oui-appsearch"><x-repost-icon name="search" size="18"/> Toplulukta ara</span>
            <button type="button" class="oui-btn oui-btn--secondary oui-icon-btn" data-oui-open="oui-search-dialog" aria-label="Ara"><x-repost-icon name="search" size="18"/></button>
            <span class="oui-avatar oui-avatar--small">O</span>
        </div>
        <div class="oui-appbody">
            <aside class="oui-appside" aria-label="Örnek menü">
                @foreach (['Ana sayfa','Keşfet','Kanallar','Kaydedilenler'] as $label)
                    <button type="button" class="oui-side-link" data-oui-appnav aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><span class="oui-mini-dot"></span>{{ $label }}</button>
                @endforeach
                <x-ografi-ui.button data-oui-open="oui-composer">＋ Gönderi oluştur</x-ografi-ui.button>
            </aside>
            <div class="oui-feed oui-stack">
                <div class="oui-row oui-between"><h3 data-oui-appnav-label>Senin için</h3><small>Akış / örnek</small></div>
                <div class="oui-storyline">
                    @foreach (['Sen','Tarih','Keşif','Sanat','Doğa'] as $label)
                        <button type="button" class="oui-story" data-oui-story="{{ $label }}"><span>{{ mb_substr($label,0,1) }}</span><small>{{ $label }}</small></button>
                    @endforeach
                </div>
                <article class="oui-feed-post oui-stack">
                    <div class="oui-row">
                        <span class="oui-avatar">K</span><div class="oui-grow"><h3>Keşif Günlüğü <span class="oui-verified" aria-label="Doğrulanmış">✓</span></h3><small>@kesif · 18 dk önce</small></div>
                        <button type="button" class="oui-btn oui-btn--ghost oui-icon-btn" data-oui-open="oui-sheet" aria-label="Gönderi menüsü">•••</button>
                    </div>
                    <p>Her yolculuk, yeni bir hikâyenin başlangıcıdır. Bugün doğanın renklerine biraz daha yakından bakalım.</p>
                    <button type="button" class="oui-art" data-oui-open="oui-gallery-dialog" aria-label="Görseli büyüt">
                        <svg viewBox="0 0 600 300" role="img" aria-label="Mavi göl ve dağlar illüstrasyonu" xmlns="http://www.w3.org/2000/svg">
                            <defs><linearGradient id="oui-sky" x2="0" y2="1"><stop stop-color="#b6dcf9"/><stop offset="1" stop-color="#e2edf7"/></linearGradient></defs>
                            <rect width="600" height="300" fill="url(#oui-sky)"/><circle cx="470" cy="68" r="36" fill="#f8f0c9"/>
                            <path d="M0 186 135 54 240 154 340 34 520 184 600 103V300H0Z" fill="#759ab6"/><path d="m135 54 38 38-28-8-22 13-26-5Zm205-20 58 49-43-12-21 13-28-5Z" fill="#f1f6fa"/>
                            <path d="M0 180 113 144 214 197 300 151 420 189 600 130V300H0Z" fill="#416e91"/><path d="M0 210Q170 180 320 220T600 202V300H0Z" fill="#5facc8"/><path d="M0 258Q180 232 330 264T600 242" fill="none" stroke="#a9d9e5" stroke-width="5"/>
                        </svg><span class="oui-art-label">↗ Görseli aç</span>
                    </button>
                    <div class="oui-row oui-between"><small>128 beğeni · 14 yorum</small><small>1,2 B görüntülenme</small></div>
                    <hr class="oui-rule">
                    <div class="oui-row oui-feed-actions">
                        <x-ografi-ui.button variant="ghost" aria-pressed="false" data-oui-toggle="Örnek gönderi beğenildi."><x-repost-icon name="like" size="19"/> <span data-oui-count>128</span></x-ografi-ui.button>
                        <x-ografi-ui.button variant="ghost" data-oui-open="oui-comments-dialog">Yorum</x-ografi-ui.button>
                        <x-ografi-ui.button variant="ghost" data-oui-open="oui-sheet">↻ Paylaş</x-ografi-ui.button>
                        <x-ografi-ui.button variant="ghost" aria-pressed="false" data-oui-toggle="Örnek gönderi kaydedildi.">Kaydet</x-ografi-ui.button>
                    </div>
                </article>
            </div>
            <aside class="oui-appside oui-appside-right oui-stack">
                <h3>Gündem</h3>
                @foreach (['Türk tarihi','Fotoğrafçılık','Kültür & sanat'] as $topic)
                    <div><strong>#{{ $topic }}</strong><br><small>{{ [128,86,54][$loop->index] }} örnek içerik</small></div>
                @endforeach
                <hr class="oui-rule"><h3>Önerilen hesap</h3>
                <div class="oui-row"><span class="oui-avatar oui-avatar--small">D</span><strong>Doğa</strong></div>
                <x-ografi-ui.button variant="secondary" data-oui-toggle="Örnek takip işlemi." aria-pressed="false">Takip et</x-ografi-ui.button>
            </aside>
        </div>
    </div>
</section>
<x-ografi-ui.card data-oui-category="social" data-oui-title="Anket oylama sonuçları">
    <div class="oui-row oui-between"><h2>Dinamik anket</h2><span class="oui-badge">Tek seçim</span></div>
    <p>Bir sonraki içerik hangi konuda olsun?</p>
    <div class="oui-stack" data-oui-poll>
        @foreach (['Tarih'=>48,'Teknoloji'=>32,'Fotoğraf'=>20] as $option => $votes)
            <button type="button" class="oui-poll-option" data-oui-votes="{{ $votes }}" aria-pressed="false"><span class="oui-poll-fill" style="--oui-percent:0%"></span><span>{{ $option }}</span><strong data-oui-percent>—</strong></button>
        @endforeach
    </div>
    <div class="oui-row oui-between"><small data-oui-poll-total>100 oy · Örnek anket</small><button type="button" class="oui-btn oui-btn--ghost" data-oui-poll-reset>Oyumu geri al</button></div>
</x-ografi-ui.card>
<x-ografi-ui.card data-oui-category="social" data-oui-title="Emoji tepkileri reaksiyon">
    <h2>Emoji tepkileri</h2><p class="oui-muted">Bir tepki seç, sayaç anında güncellensin.</p>
    <div class="oui-reactions" aria-label="Tepki seç">
        @foreach (['👍'=>'Beğen','❤️'=>'Sevgi','😂'=>'Komik','😮'=>'Şaşkın','👏'=>'Alkış'] as $emoji=>$label)
            <button type="button" data-oui-reaction="{{ $label }}" aria-pressed="false" aria-label="{{ $label }}">{{ $emoji }}</button>
        @endforeach
    </div>
    <div class="oui-row oui-between"><small data-oui-reaction-label>Henüz tepki seçilmedi.</small><strong><span data-oui-reaction-count>42</span> tepki</strong></div>
</x-ografi-ui.card>
<x-ografi-ui.card data-oui-category="forms" data-oui-title="Dosya yükleme sürükle bırak resim">
    <h2>Medya yükleyici</h2><p class="oui-muted">Yerel dosya önizlemesi. Sunucuya yükleme yapılmaz.</p>
    <label class="oui-drop" data-oui-drop><span class="oui-upload-icon">↑</span><strong>Görsel seç veya sürükle</strong><small>JPEG, PNG, WebP · En fazla 5 MB</small><input type="file" accept="image/jpeg,image/png,image/webp" data-oui-file></label>
    <div class="oui-row" data-oui-file-preview hidden><img data-oui-file-image alt="Seçilen görsel" class="oui-thumb"><small class="oui-grow" data-oui-file-name></small><x-ografi-ui.button variant="secondary" data-oui-file-remove>Kaldır</x-ografi-ui.button></div>
</x-ografi-ui.card>
<x-ografi-ui.card data-oui-category="forms" data-oui-title="Ayarlar switch seçenekler gizlilik">
    <h2>Ayarlar ve tercihler</h2>
    @foreach (['E-posta bildirimleri','Yeni yorum uyarıları','Profil görünürlüğü'] as $label)
        <label class="oui-setting"><span><strong>{{ $label }}</strong><small>Örnek tercih</small></span><input type="checkbox" role="switch" class="oui-switch" @checked($loop->first)></label>
    @endforeach
    <small>Değişiklikler yalnızca önizleme süresince geçerlidir.</small>
</x-ografi-ui.card>
<x-ografi-ui.card data-oui-category="feedback" data-oui-title="Aktivite geçmişi zaman çizelgesi">
    <h2>Aktivite zaman çizelgesi</h2>
    <ol class="oui-timeline">
        @foreach (['Gönderi düzenlendi'=>'Bugün, 14:30','Kapak görseli güncellendi'=>'Bugün, 12:10','Gönderi yayımlandı'=>'Dün, 09:15'] as $label=>$time)
            <li><strong>{{ $label }}</strong><small>{{ $time }}</small></li>
        @endforeach
    </ol>
</x-ografi-ui.card>
<x-ografi-ui.card data-oui-category="feedback" data-oui-title="İstatistik gösterge paneli grafik">
    <div class="oui-row oui-between"><h2>İçerik istatistikleri</h2><span class="oui-badge">7 gün · Örnek</span></div>
    <div class="oui-metrics"><div><small>Görüntülenme</small><strong>12,4 B</strong><span>↑ %18</span></div><div><small>Etkileşim</small><strong>1.286</strong><span>↑ %9</span></div></div>
    <div class="oui-chart" role="img" aria-label="Örnek haftalık görüntülenme grafiği: pazartesiden pazara 30, 55, 41, 70, 60, 85, 76 birim">
        @foreach ([30,55,41,70,60,85,76] as $height)
            <div><span style="--oui-bar:{{ $height }}%"></span><small>{{ ['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'][$loop->index] }}</small></div>
        @endforeach
    </div>
</x-ografi-ui.card>
<x-ografi-ui.card data-oui-category="navigation" data-oui-title="Komut paleti arama klavye">
    <h2>Komut paleti</h2><p class="oui-muted">Bileşenlere klavyeden hızlı erişim.</p>
    <button type="button" class="oui-command-trigger" data-oui-open="oui-search-dialog"><span><x-repost-icon name="search" size="18"/> Bir bileşen bul...</span><kbd>Ctrl K</kbd></button>
    <small>Arama, kit kataloğunu filtreler.</small>
</x-ografi-ui.card>
<x-ografi-ui.card data-oui-category="foundation" data-oui-title="Renk paleti design tokens tipografi kod kopyalama">
    <h2>Tasarım değişkenleri</h2>
    <div class="oui-swatches">
        @foreach (['--oui-primary'=>'Birincil','--oui-bg'=>'Arka plan','--oui-surface'=>'Yüzey','--oui-text'=>'Metin','--oui-border'=>'Kenarlık'] as $token=>$label)
            <button type="button" data-oui-copy="{{ $token }}" class="oui-swatch"><span style="background:var({{ $token }})"></span><small>{{ $label }}</small></button>
        @endforeach
    </div>
    <div class="oui-code"><code>&lt;x-ografi-ui.button&gt;Giriş&lt;/x-ografi-ui.button&gt;</code><button type="button" class="oui-btn oui-btn--secondary" data-oui-copy="&lt;x-ografi-ui.button&gt;Giriş&lt;/x-ografi-ui.button&gt;">Kopyala</button></div>
</x-ografi-ui.card>
