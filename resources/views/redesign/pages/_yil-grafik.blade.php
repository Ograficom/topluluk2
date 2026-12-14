{{-- Yıl özeti çizgi grafiği: yumuşak eğri, altı degrade dolgu, ay etiketleri. Değişkenler: $id, $seriler = [[ad, [12 sayı], renk]] --}}
@php
    $gW = 600; $gH = 170; $gUst = 14; $gAlt = 10;
    $gMax = max(1, ...array_map(fn ($s) => max($s[1]), $seriler));
    $gNokta = function (array $veri) use ($gW, $gH, $gUst, $gAlt, $gMax) {
        $adim = $gW / 11;
        return array_map(fn ($v, $i) => [round($i * $adim, 2), round($gUst + ($gH - $gUst - $gAlt) * (1 - $v / $gMax), 2)], $veri, array_keys($veri));
    };
    // Catmull-Rom → kübik Bézier: noktalardan geçen yumuşak eğri
    $gTaban = $gH - $gAlt;
    $gYol = function (array $p) use ($gTaban, $gUst) {
        $d = 'M'.$p[0][0].','.$p[0][1];
        for ($i = 0; $i < count($p) - 1; $i++) {
            $p0 = $p[max(0, $i - 1)]; $p1 = $p[$i]; $p2 = $p[$i + 1]; $p3 = $p[min(count($p) - 1, $i + 2)];
            // Kontrol noktaları taban ve tavanın dışına taşmasın (eğri sıfırın altına inmesin)
            $c1 = [round($p1[0] + ($p2[0] - $p0[0]) / 6, 2), round(min($gTaban, max($gUst, $p1[1] + ($p2[1] - $p0[1]) / 6)), 2)];
            $c2 = [round($p2[0] - ($p3[0] - $p1[0]) / 6, 2), round(min($gTaban, max($gUst, $p2[1] - ($p3[1] - $p1[1]) / 6)), 2)];
            $d .= ' C'.$c1[0].','.$c1[1].' '.$c2[0].','.$c2[1].' '.$p2[0].','.$p2[1];
        }
        return $d;
    };
    $gAylar = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
    $gAylarUzun = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
@endphp
<div class="yil-grafik">
    @if (count($seriler) > 1)
        <div class="yil-grafik-lejant">
            @foreach ($seriler as [$sAd, $sVeri, $sRenk])
                <span><i style="background:{{ $sRenk }}"></i>{{ $sAd }} <b>{{ number_format(array_sum($sVeri), 0, ',', '.') }}</b></span>
            @endforeach
        </div>
    @endif
    <svg viewBox="-6 0 {{ $gW + 12 }} {{ $gH }}" preserveAspectRatio="none" role="img" aria-label="Aylara göre {{ collect($seriler)->pluck(0)->implode(' ve ') }}">
        <defs>
            @foreach ($seriler as [$sAd, $sVeri, $sRenk])
                <linearGradient id="{{ $id }}-d{{ $loop->index }}" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0" style="stop-color:{{ $sRenk }};stop-opacity:.22"/>
                    <stop offset="1" style="stop-color:{{ $sRenk }};stop-opacity:0"/>
                </linearGradient>
            @endforeach
        </defs>
        @foreach ([0.25, 0.5, 0.75] as $gOran)
            <line x1="0" x2="{{ $gW }}" y1="{{ round($gUst + ($gH - $gUst - $gAlt) * $gOran, 2) }}" y2="{{ round($gUst + ($gH - $gUst - $gAlt) * $gOran, 2) }}" class="yil-grafik-izgara"/>
        @endforeach
        @foreach ($seriler as [$sAd, $sVeri, $sRenk])
            @php $sP = $gNokta($sVeri); $sD = $gYol($sP); @endphp
            <path d="{{ $sD }} L{{ $gW }},{{ $gH }} L0,{{ $gH }} Z" fill="url(#{{ $id }}-d{{ $loop->index }})"/>
            <path d="{{ $sD }}" fill="none" style="stroke:{{ $sRenk }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
        @endforeach
    </svg>
    <div class="yil-grafik-aylar" aria-hidden="true">
        @foreach ($gAylar as $gI => $gAy)
            <span title="{{ $gAylarUzun[$gI] }}: {{ collect($seriler)->map(fn ($s) => $s[0].' '.$s[1][$gI])->implode(', ') }}">{{ $gAy }}</span>
        @endforeach
    </div>
</div>
