@php
    $viewerTitles = ['moon' => 'Ay', 'sun' => 'Güneş', 'mars' => 'Mars', 'jupiter' => 'Jüpiter', 'blackhole' => 'Kara delik', 'gobeklitepe' => 'Göbekli Tepe'];
    $viewerPreset = array_key_exists($interactivePreset ?? 'moon', $viewerTitles) ? ($interactivePreset ?? 'moon') : 'moon';
    $viewerTitle = $viewerTitles[$viewerPreset];
@endphp
<div class="ogra-interactive" data-ogra-moon data-preset="{{ $viewerPreset }}" @if($viewerPreset === 'jupiter') data-jupiter-texture="{{ asset('assets/img/interactive/jupiter-cassini.jpg') }}" @endif>
    <div class="ogra-interactive__stage">
        <div class="ogra-interactive__heading"><strong>{{ $viewerTitle }}</strong></div>
        <div class="ogra-interactive__start" data-moon-loading>
            <span data-moon-status role="status">{{ $viewerTitle }} modeli yükleniyor…</span>
            <button type="button" data-moon-start hidden>Tekrar dene</button>
        </div>
        <div class="ogra-interactive__gesture" data-moon-gesture hidden aria-hidden="true">
            <img src="{{ asset('assets/img/interactive/swipe-360.gif') }}" width="43" height="48" alt="" decoding="async">
            <span>360°</span>
        </div>
        <div class="ogra-interactive__globe" hidden>
            <canvas width="400" height="400" aria-label="Etkileşimli {{ $viewerTitle }} modeli" tabindex="0"></canvas>
            <div class="ogra-interactive__markers"></div>
        </div>
        <div class="ogra-interactive__controls" hidden>
            <button type="button" data-moon-action="reset" aria-label="Görünümü sıfırla" title="Sıfırla"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 12a9 9 0 1 1 3 6.7M3 4v8h8"/></svg></button>
            <button type="button" data-moon-action="spin" aria-pressed="false" aria-label="Otomatik döndür" title="Otomatik döndür"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" data-moon-play><path d="m9 5 11 7-11 7z"/></svg><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" data-moon-pause hidden><path d="M9 5v14M15 5v14"/></svg></button>
            <button type="button" data-moon-action="labels" aria-pressed="true" aria-label="Bilgi noktaları" title="Bilgi noktaları"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 3h8l10 10-8 8L3 11z"/><circle cx="8" cy="8" r="1"/></svg></button>
            @if($viewerPreset === 'gobeklitepe')
                <button type="button" data-moon-action="walk" aria-pressed="false" aria-label="İçeride yürü" title="İçeride yürü"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="13" cy="4" r="2"/><path d="m9 21 2.5-6 2.5 2v4M7 12l3-4h4l2 4 3 1M10 8l1.5 7"/></svg></button>
            @endif
            @if($viewerPreset !== 'gobeklitepe')
            <button type="button" data-moon-action="out" aria-label="Uzaklaştır" title="Uzaklaştır"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/></svg></button>
            @endif
            <input type="range" min="1" max="2.5" step=".05" value="1" aria-label="Yakınlaştırma" data-moon-zoom>
            @if($viewerPreset !== 'gobeklitepe')
            <button type="button" data-moon-action="in" aria-label="Yakınlaştır" title="Yakınlaştır"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M12 5v14"/></svg></button>
            @endif
            <button type="button" data-moon-action="full" aria-label="Tam ekran" title="Tam ekran"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5"/></svg></button>
        </div>
    </div>
    <section class="ogra-interactive__info" aria-label="Seçilen {{ $viewerTitle }} bilgi noktası" hidden>
        <div class="ogra-interactive__info-head">
            <div aria-live="polite" aria-atomic="true">
                <div class="ogra-interactive__info-type" data-moon-info-type></div>
                <strong class="ogra-interactive__info-title" data-moon-info-title></strong>
            </div>
            <button type="button" data-moon-info-close aria-label="Bilgiyi kapat" title="Kapat"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
        </div>
        <div class="ogra-interactive__info-fact" data-moon-info-fact></div>
        <p class="ogra-interactive__info-text" data-moon-info-text></p>
    </section>
    {{-- Moon texture: NASA SVS / LRO; see assets/img/interactive/README.md. --}}
    @if($viewerPreset === 'jupiter')
        <details class="ogra-source-card">
            <summary class="ogra-source-card__summary">
                <span class="ogra-source-card__heading">
                    <small>GÖRSEL KAYNAKLARI</small>
                    <strong>3D model ve gezegen haritası</strong>
                </span>
                <svg class="ogra-source-card__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="ogra-source-card__body">
                <a class="ogra-source-card__item" href="https://science.nasa.gov/resource/jupiter-3d-model/" target="_blank" rel="noopener noreferrer">
                    <span class="ogra-source-card__item-text"><strong>NASA · Jüpiter 3D modeli</strong><small>Visualization Technology Applications and Development</small></span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M19 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>
                </a>
                <a class="ogra-source-card__item" href="https://www.planetary.org/space-images/merged-cassini-and-juno" target="_blank" rel="noopener noreferrer">
                    <span class="ogra-source-card__item-text"><strong>Cassini ve Juno</strong><small>Yüksek çözünürlüklü bileşik renk haritası</small></span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M19 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>
                </a>
                <a class="ogra-source-card__item" href="https://www.jpl.nasa.gov/images/pia07782-cassinis-best-maps-of-jupiter-cylindrical-map/" target="_blank" rel="noopener noreferrer">
                    <span class="ogra-source-card__item-text"><strong>Cassini · PIA07782</strong><small>Yedek Jüpiter renk haritası</small></span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M19 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>
                </a>
                <div class="ogra-source-card__credit">
                    <p>NASA/JPL-Caltech/SSI/SwRI/MSSS/ASI/INAF/JIRAM/Björn Jónsson · <a href="https://creativecommons.org/licenses/by/3.0/" target="_blank" rel="noopener noreferrer">CC BY 3.0</a></p>
                    <p>Bileşik harita 8K/4K boyutlarına ölçeklenmiş ve 3D modelde aydınlatılmıştır. Yedek harita: NASA/JPL/Space Science Institute.</p>
                </div>
            </div>
        </details>
    @endif
    @if($viewerPreset === 'blackhole')
        <details class="ogra-source-card">
            <summary class="ogra-source-card__summary">
                <span class="ogra-source-card__heading"><small>GÖRSEL KAYNAKLARI</small><strong>Kara delik · Eğitsel görselleştirme</strong></span>
                <svg class="ogra-source-card__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="ogra-source-card__body">
                <a class="ogra-source-card__item" href="https://science.nasa.gov/universe/black-holes/anatomy/" target="_blank" rel="noopener noreferrer">
                    <span class="ogra-source-card__item-text"><strong>NASA · Kara delik anatomisi</strong><small>Olay ufku, yığılma diski ve kütleçekimsel merceklenme</small></span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M19 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>
                </a>
                <div class="ogra-source-card__credit"><p>Eric Bruneton · <a href="https://github.com/ebruneton/black_hole_shader" target="_blank" rel="noopener noreferrer">A Real-time High-quality Black Hole Shader</a> (2020), BSD-3-Clause. Ografi için kamera ve arayüz uyarlanmıştır. Dönmeyen Schwarzschild kara deliğinin bilimsel görselleştirmesidir; gerçek gözlem görüntüsü değildir. Arka plan temsili yıldız alanıdır.</p></div>
            </div>
        </details>
    @endif
    @if($viewerPreset === 'gobeklitepe')
        <details class="ogra-source-card">
            <summary class="ogra-source-card__summary">
                <span class="ogra-source-card__heading"><small>GÖRSEL KAYNAKLARI</small><strong>Göbekli Tepe · Yapı D rekonstrüksiyonu</strong></span>
                <svg class="ogra-source-card__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="ogra-source-card__body">
                <a class="ogra-source-card__item" href="https://www.dainst.blog/the-tepe-telegrams/2016/10/14/of-animals-and-a-headless-man-gobekli-tepe-pillar-43/" target="_blank" rel="noopener noreferrer">
                    <span class="ogra-source-card__item-text"><strong>DAI · Tepe Telegrams</strong><small>P43 ve Yapı D kabartmaları</small></span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M19 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>
                </a>
                <a class="ogra-source-card__item" href="https://whc.unesco.org/en/list/1572/" target="_blank" rel="noopener noreferrer">
                    <span class="ogra-source-card__item-text"><strong>UNESCO · Göbekli Tepe</strong><small>Dünya Mirası Listesi kaydı</small></span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M19 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>
                </a>
                <a class="ogra-source-card__item" href="https://metaverse.bilgi.org.tr/projects/gobeklitepe/" target="_blank" rel="noopener noreferrer">
                    <span class="ogra-source-card__item-text"><strong>İstanbul Bilgi Üniversitesi · Metaverse</strong><small>Göbekli Tepe sanal rekonstrüksiyon projesi</small></span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M19 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>
                </a>
                <div class="ogra-source-card__credit"><p>Model, Ografi için tarayıcıda prosedürel olarak üretilmiş temsili bir rekonstrüksiyondur; fotogrametrik tarama değildir. P18, P31, P43 ve taş levha kabartmaları yayımlanmış tanımlara dayanır. Çevre dikilitaşlarının yerleşimi ve bazı motifleri temsilidir. Yürüme modunda sürükleyerek bakabilir, zemine dokunarak ilerleyebilir veya W A S D tuşlarıyla yürüyebilirsiniz.</p></div>
            </div>
        </details>
    @endif
    <noscript>3D oynatıcı için JavaScript gereklidir.</noscript>
</div>
