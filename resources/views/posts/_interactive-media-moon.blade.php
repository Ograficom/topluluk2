<div class="ogra-interactive" data-ogra-moon data-texture="{{ asset('assets/img/interactive/moon-lroc-2k.jpg') }}">
    <div class="ogra-interactive__stage">
        <div class="ogra-interactive__heading"><strong>Ay</strong><span>3D keşif</span></div>
        <div class="ogra-interactive__start">
            <button type="button" data-moon-start>▶ Ay'ı keşfet</button>
            <small>360° döndür · Yakınlaştır · Bilgi noktaları</small>
        </div>
        <div class="ogra-interactive__globe" hidden>
            <canvas width="400" height="400" aria-label="Etkileşimli Ay modeli" tabindex="0"></canvas>
            <div class="ogra-interactive__markers"></div>
        </div>
        <div class="ogra-interactive__info" role="status" hidden></div>
        <div class="ogra-interactive__controls" hidden>
            <button type="button" data-moon-action="reset" aria-label="Görünümü sıfırla" title="Sıfırla">↻</button>
            <button type="button" data-moon-action="spin" aria-pressed="false" aria-label="Otomatik döndür" title="Otomatik döndür">▶</button>
            <button type="button" data-moon-action="labels" aria-pressed="true" aria-label="Bilgi noktaları" title="Bilgi noktaları">◎</button>
            <button type="button" data-moon-action="out" aria-label="Uzaklaştır" title="Uzaklaştır">−</button>
            <input type="range" min="1" max="2.5" step=".05" value="1" aria-label="Yakınlaştırma" data-moon-zoom>
            <button type="button" data-moon-action="in" aria-label="Yakınlaştır" title="Yakınlaştır">+</button>
            <button type="button" data-moon-action="full" aria-label="Tam ekran" title="Tam ekran">⛶</button>
        </div>
    </div>
    <div class="ogra-interactive__credit">Ay yüzeyi: <a href="https://svs.gsfc.nasa.gov/4720/" rel="noopener noreferrer" target="_blank">NASA SVS / LRO</a> · Eğitim amaçlı küresel model</div>
    <noscript>3D oynatıcı için JavaScript gereklidir.</noscript>
</div>
