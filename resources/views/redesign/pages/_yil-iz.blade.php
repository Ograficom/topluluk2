{{-- Gri sayı kutusunun dibinde ince eğri (aylara göre); veri yoksa çizilmez. Değişken: $veri (12 sayı) --}}
@php
    $iVeri = array_values(array_map('intval', $veri ?? []));
@endphp
@if (count($iVeri) === 12 && array_sum($iVeri) > 0)
    @php
        $iW = 120; $iH = 30; $iMax = max(1, max($iVeri));
        $iP = array_map(fn ($v, $i) => [round($i * $iW / 11, 2), round(4 + ($iH - 8) * (1 - $v / $iMax), 2)], $iVeri, array_keys($iVeri));
        $iD = 'M'.$iP[0][0].','.$iP[0][1];
        for ($k = 0; $k < 11; $k++) {
            $a = $iP[max(0, $k - 1)]; $b = $iP[$k]; $c = $iP[$k + 1]; $d = $iP[min(11, $k + 2)];
            $iD .= ' C'.round($b[0] + ($c[0] - $a[0]) / 6, 2).','.round(min($iH - 4, max(4, $b[1] + ($c[1] - $a[1]) / 6)), 2)
                .' '.round($c[0] - ($d[0] - $b[0]) / 6, 2).','.round(min($iH - 4, max(4, $c[1] - ($d[1] - $b[1]) / 6)), 2)
                .' '.$c[0].','.$c[1];
        }
    @endphp
    <svg class="yil-iz" viewBox="0 0 {{ $iW }} {{ $iH }}" preserveAspectRatio="none" aria-hidden="true">
        <path d="{{ $iD }} L{{ $iW }},{{ $iH }} L0,{{ $iH }} Z" class="yil-iz-dolgu"/>
        <path d="{{ $iD }}" class="yil-iz-cizgi"/>
    </svg>
@endif
