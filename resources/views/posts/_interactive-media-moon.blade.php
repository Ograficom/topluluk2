@php
    $viewerTitles = ['moon' => 'Ay', 'sun' => 'Güneş', 'mars' => 'Mars', 'jupiter' => 'Jüpiter'];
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
            <button type="button" data-moon-action="out" aria-label="Uzaklaştır" title="Uzaklaştır"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/></svg></button>
            <input type="range" min="1" max="2.5" step=".05" value="1" aria-label="Yakınlaştırma" data-moon-zoom>
            <button type="button" data-moon-action="in" aria-label="Yakınlaştır" title="Yakınlaştır"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M12 5v14"/></svg></button>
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
        <details style="font-size:11px;margin:4px 0;color:inherit">
            <summary style="cursor:pointer">Görsel kaynakları</summary>
            <p>NASA/JPL-Caltech/SSI/SwRI/MSSS/ASI/INAF/JIRAM/Björn Jónsson — <a href="https://www.planetary.org/space-images/merged-cassini-and-juno" target="_blank" rel="noopener noreferrer">Cassini ve Juno bileşik haritası</a>, <a href="https://creativecommons.org/licenses/by/3.0/" target="_blank" rel="noopener noreferrer">CC BY 3.0</a>. 8K/4K boyutlarına ölçeklenmiş ve 3D modelde aydınlatılmıştır. Yedek harita: NASA/JPL/Space Science Institute, PIA07782.</p>
        </details>
    @endif
    <noscript>3D oynatıcı için JavaScript gereklidir.</noscript>
</div>
