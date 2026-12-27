@php
    $deviceNames = ['mobile' => 'Mobil', 'desktop' => 'Masaüstü'];
    $metricNames = [
        'score' => ['Puan', 'Lighthouse performans puanı'],
        'lcp' => ['LCP', 'En büyük içerikli boyama'],
        'fcp' => ['FCP', 'İlk içerikli boyama'],
        'tbt' => ['TBT', 'Toplam engelleme süresi'],
        'cls' => ['CLS', 'Kümülatif düzen kayması'],
    ];
    $gradeLabels = ['good' => 'İyi', 'avg' => 'İyileştirilmeli', 'poor' => 'Kötü'];
    $grade = function (string $metric, $value) use ($thresholds): ?string {
        if (! is_numeric($value)) return null;
        [$good, $poor] = $thresholds[$metric];
        if ($metric === 'score') return $value >= $good ? 'good' : ($value >= $poor ? 'avg' : 'poor');
        return $value <= $good ? 'good' : ($value <= $poor ? 'avg' : 'poor');
    };
    $fmt = function (string $metric, $value): string {
        if (! is_numeric($value)) return '—';
        return match ($metric) {
            'lcp', 'fcp' => number_format($value / 1000, 2, ',', '.').' sn',
            'tbt' => number_format($value, 0, ',', '.').' ms',
            'cls' => number_format($value, 3, ',', '.'),
            default => (string) (int) round($value),
        };
    };
    // Eşik çubuğu üzerindeki işaret: iyi / iyileştirilmeli / kötü bölgeleri eşit genişlikte, değer bölgesinde orantılı.
    $marker = function (string $metric, $value) use ($thresholds): ?float {
        if (! is_numeric($value)) return null;
        [$good, $poor] = $thresholds[$metric];
        if ($metric === 'score') {
            $p = $value >= $good ? 66.7 + ($value - $good) / (100 - $good) * 33.3 : ($value >= $poor ? 33.3 + ($value - $poor) / ($good - $poor) * 33.4 : $value / $poor * 33.3);
        } else {
            $p = $value <= $good ? $value / $good * 33.3 : ($value <= $poor ? 33.3 + ($value - $good) / ($poor - $good) * 33.4 : 66.7 + min(1, ($value - $poor) / $poor) * 33.3);
        }
        return round(max(1.5, min(98.5, $p)), 1);
    };
    $when = function ($iso, string $format = 'd.m.Y H:i'): string {
        try { return \Illuminate\Support\Carbon::parse($iso)->timezone('Europe/Istanbul')->locale('tr')->translatedFormat($format); } catch (\Throwable) { return (string) $iso; }
    };
    $savings = function (array $s): int {
        if (isset($s['savings_ms']) && is_numeric($s['savings_ms'])) return (int) $s['savings_ms'];
        // Eski kayıtlar: "Est savings of 1,230 ms" / "1,2 s" gibi metinden çıkar.
        if (preg_match('/([\d.,]+)\s*(ms|s)\b/i', (string) ($s['display'] ?? ''), $m)) {
            $n = (float) str_replace(',', '.', str_replace(['.', ' '], '', preg_replace('/,(?=\d{3}\b)/', '', $m[1])));
            return (int) round(strtolower($m[2]) === 's' ? $n * 1000 : $n);
        }
        return 0;
    };
    $gaugeC = 2 * M_PI * 52;
@endphp

<x-filament-panels::page>
    <style>
        .psr { --good:#0cce6b; --avg:#ffa400; --poor:#ff4e42; --good-t:#018642; --avg-t:#b25800; --poor-t:#cc0f00;
               --mob:#3b82f6; --desk:#8b5cf6; --line:rgba(128,128,128,.18); --soft:rgba(128,128,128,.07); --muted:var(--og-muted);
               display:grid; gap:1rem; }
        .dark .psr { --good-t:#3ddc84; --avg-t:#ffb547; --poor-t:#ff7a70; --line:rgba(255,255,255,.1); --soft:rgba(255,255,255,.04); --muted:var(--og-muted); }
        .psr-t-good{color:var(--good-t)} .psr-t-avg{color:var(--avg-t)} .psr-t-poor{color:var(--poor-t)}
        .psr-durum { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem 1rem; font-size:.875rem; }
        .psr-hap { display:inline-flex; align-items:center; gap:.4rem; padding:.25rem .7rem; border-radius:999px; font-weight:500; font-size:.8rem; background:var(--soft); }
        .psr-hap i { width:.5rem; height:.5rem; border-radius:50%; background:currentColor; }
        .psr-izgara { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr)); gap:1rem; }
        .psr-cihaz { display:grid; grid-template-columns:auto 1fr; gap:1.25rem; align-items:center; }
        @media (max-width:480px){ .psr-cihaz{ grid-template-columns:1fr; justify-items:center; text-align:center } }
        .psr-gauge { position:relative; width:132px; height:132px; }
        .psr-gauge b { position:absolute; inset:0; display:grid; place-items:center; font-size:2.1rem; font-weight:500; line-height:1; }
        .psr-gauge svg { transform:rotate(-90deg); }
        .psr-gauge circle { transition:stroke-dasharray .6s ease; }
        .psr-delta { display:inline-flex; align-items:center; gap:.2rem; font-size:.75rem; font-weight:500; padding:.1rem .45rem; border-radius:999px; background:var(--soft); }
        .psr-metrik { display:grid; gap:.35rem; padding:.7rem 0; border-top:1px solid var(--line); }
        .psr-metrik:first-child { border-top:0; padding-top:0; }
        .psr-metrik-ust { display:flex; justify-content:space-between; align-items:baseline; gap:.5rem; font-size:.85rem; }
        .psr-metrik-ust span { color:var(--muted); }
        .psr-metrik-ust strong { font-size:1.05rem; }
        .psr-esik { position:relative; display:grid; grid-template-columns:1fr 1fr 1fr; gap:3px; height:6px; margin-top:.15rem; }
        .psr-esik span { border-radius:3px; opacity:.85; }
        .psr-esik em { position:absolute; top:-4px; width:3px; height:14px; border-radius:2px; background:currentColor; transform:translateX(-50%); box-shadow:0 0 0 2px var(--psr-bg, #fff); }
        .dark .psr-esik em { --psr-bg:var(--og-card); }
        .dark .psr { --psr-dot:var(--og-card); }
        .psr-esik-not { display:flex; justify-content:space-between; font-size:.68rem; color:var(--muted); }
        .psr-sekme { display:flex; flex-wrap:wrap; gap:.35rem; }
        .psr-sekme button { padding:.3rem .75rem; border-radius:999px; font-size:.8rem; font-weight:500; background:var(--soft); color:inherit; }
        .psr-sekme button[aria-pressed="true"] { background:var(--mob); color:#fff; }
        .psr-lejant { display:flex; gap:1rem; font-size:.8rem; color:var(--muted); }
        .psr-lejant span { display:inline-flex; align-items:center; gap:.35rem; }
        .psr-lejant i { width:14px; height:3px; border-radius:2px; }
        .psr-grafik svg { width:100%; height:auto; display:block; overflow:visible; }
        .psr-grafik text { font-size:12px; fill:var(--muted); }
        .psr-oneri { display:grid; gap:.6rem; }
        .psr-oneri-s { display:grid; gap:.25rem; font-size:.85rem; }
        .psr-oneri-s div:first-child { display:flex; justify-content:space-between; gap:.75rem; }
        .psr-oneri-s div:first-child span:last-child { color:var(--muted); white-space:nowrap; font-variant-numeric:tabular-nums; }
        .psr-oneri-bar { height:8px; border-radius:4px; background:var(--soft); overflow:hidden; }
        .psr-oneri-bar i { display:block; height:100%; border-radius:4px; background:linear-gradient(90deg, var(--avg), var(--poor)); }
        .psr-tablo { width:100%; font-size:.85rem; border-collapse:collapse; }
        .psr-tablo th { text-align:left; font-weight:500; color:var(--muted); font-size:.75rem; padding:.5rem .75rem; white-space:nowrap; }
        .psr-tablo td { padding:.55rem .75rem; border-top:1px solid var(--line); white-space:nowrap; font-variant-numeric:tabular-nums; }
        .psr-puan { display:inline-grid; place-items:center; min-width:2.2rem; padding:.1rem .45rem; border-radius:999px; font-weight:500; font-size:.8rem; }
        .psr-puan.good { background:rgba(12,206,107,.14); color:var(--good-t); }
        .psr-puan.avg { background:rgba(255,164,0,.16); color:var(--avg-t); }
        .psr-puan.poor { background:rgba(255,78,66,.14); color:var(--poor-t); }
        .psr-cihaz-et { display:inline-flex; align-items:center; gap:.35rem; }
        .psr-cihaz-et i { width:.5rem; height:.5rem; border-radius:50%; }
        .psr-bos { padding:1.5rem; text-align:center; color:var(--muted); font-size:.9rem; }
    </style>

    <div wire:poll.5s class="psr">
        {{-- 1. Durum --}}
        <x-filament::section>
            <div class="psr-durum">
                @if ($requested)
                    <span class="psr-hap" style="color:var(--mob)"><i></i>Test başlatılıyor…</span>
                @elseif ($running)
                    <span class="psr-hap" style="color:var(--mob)"><i></i>Mobil ve masaüstü ölçülüyor…</span>
                @elseif ($launchFailed)
                    <span class="psr-hap psr-t-poor"><i></i>Test başlamadı</span>
                    <span>PHP CLI ve sunucu işlem izinlerini kontrol edin.</span>
                @elseif (($status['state'] ?? null) === 'running')
                    <span class="psr-hap psr-t-avg"><i></i>Önceki test yarıda kaldı</span>
                @elseif (($status['state'] ?? null) === 'completed')
                    <span class="psr-hap psr-t-good"><i></i>Son test tamamlandı</span>
                @elseif (($status['state'] ?? null) === 'failed')
                    <span class="psr-hap psr-t-poor"><i></i>Son test başarısız</span>
                @endif
                @if (!empty($status['at']))
                    <span style="color:var(--muted)">{{ $when($status['at'], 'j F Y, H:i') }}</span>
                @endif
                <span style="color:var(--muted);margin-left:auto">Ana sayfa her gün 08.00'de otomatik test edilir.</span>
            </div>
            @if (($status['state'] ?? null) === 'failed')
                @foreach ($status['errors'] ?? [] as $device => $error)
                    <p class="psr-t-poor" style="font-size:.85rem;margin-top:.5rem">{{ ['mobile' => 'Mobil', 'desktop' => 'Masaüstü', 'report' => 'Rapor'][$device] ?? 'Test' }}: {{ $error }}</p>
                @endforeach
            @endif
            @unless ($configured)
                <p class="psr-t-avg" style="font-size:.85rem;margin-top:.5rem">PageSpeed API anahtarı (PAGESPEED_API_KEY) tanımlı değil.</p>
            @endunless
            @if ($historyError)
                <p class="psr-t-poor" style="font-size:.85rem;margin-top:.5rem">Ölçüm geçmişi okunamadı. Dosya izinlerini veya JSON kaydını kontrol edin.</p>
            @endif
        </x-filament::section>

        {{-- 2. Cihaz kartları: puan halkası + metrikler ve eşik çubukları --}}
        <div class="psr-izgara">
            @foreach ($deviceNames as $strategy => $label)
                @php
                    $row = $latest->get($strategy);
                    $prev = $previous[$strategy] ?? null;
                    $score = $row['score'] ?? null;
                    $g = $grade('score', $score);
                    $delta = ($row && $prev && is_numeric($prev['score'] ?? null)) ? $score - $prev['score'] : null;
                @endphp
                <x-filament::section wire:key="psr-cihaz-{{ $strategy }}">
                    <x-slot name="heading">{{ $label }}</x-slot>
                    @if ($row)
                        <x-slot name="description">{{ $when($row['at'], 'j F Y, H:i') }} · Lighthouse laboratuvar ölçümü</x-slot>
                        <div class="psr-cihaz">
                            <div style="display:grid;justify-items:center;gap:.5rem">
                                <div class="psr-gauge" role="img" aria-label="{{ $label }} performans puanı {{ $score }} / 100, {{ $gradeLabels[$g] }}">
                                    <svg viewBox="0 0 132 132" width="132" height="132" aria-hidden="true">
                                        <circle cx="66" cy="66" r="52" fill="none" stroke="var(--{{ $g }})" stroke-opacity=".14" stroke-width="12" />
                                        <circle cx="66" cy="66" r="52" fill="none" stroke="var(--{{ $g }})" stroke-width="12" stroke-linecap="round"
                                                stroke-dasharray="{{ round($score / 100 * $gaugeC, 2) }} {{ round($gaugeC, 2) }}" />
                                    </svg>
                                    <b class="psr-t-{{ $g }}">{{ $score }}</b>
                                </div>
                                <span class="psr-t-{{ $g }}" style="font-size:.8rem;font-weight:600">{{ $gradeLabels[$g] }}</span>
                                @if ($delta !== null)
                                    <span class="psr-delta {{ $delta > 0 ? 'psr-t-good' : ($delta < 0 ? 'psr-t-poor' : '') }}" title="Bir önceki ölçüme göre">
                                        {{ $delta > 0 ? '▲ +'.$delta : ($delta < 0 ? '▼ '.$delta : '= 0') }}
                                    </span>
                                @endif
                            </div>
                            <div style="width:100%">
                                @foreach (['lcp', 'fcp', 'tbt', 'cls'] as $metric)
                                    @php $v = $row[$metric] ?? null; $mg = $grade($metric, $v); $pos = $marker($metric, $v); @endphp
                                    <div class="psr-metrik">
                                        <div class="psr-metrik-ust">
                                            <span title="{{ $metricNames[$metric][1] }}">{{ $metricNames[$metric][0] }} · {{ $metricNames[$metric][1] }}</span>
                                            <strong class="{{ $mg ? 'psr-t-'.$mg : '' }}">{{ $fmt($metric, $v) }}</strong>
                                        </div>
                                        @if ($pos !== null)
                                            <div class="psr-esik psr-t-{{ $mg }}" role="img" aria-label="{{ $metricNames[$metric][0] }}: {{ $gradeLabels[$mg] }}">
                                                <span style="background:var(--good)"></span><span style="background:var(--avg)"></span><span style="background:var(--poor)"></span>
                                                <em style="left:{{ $pos }}%"></em>
                                            </div>
                                            <div class="psr-esik-not">
                                                <span>≤ {{ $fmt($metric, $thresholds[$metric][0]) }}</span>
                                                <span>&gt; {{ $fmt($metric, $thresholds[$metric][1]) }}</span>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="psr-bos">Henüz ölçüm yok. Sağ üstteki "Şimdi test et" ile başlatabilirsiniz.</div>
                    @endif
                </x-filament::section>
            @endforeach
        </div>

        {{-- 3. Trend grafiği --}}
        <x-filament::section>
            <x-slot name="heading">Son 30 gün</x-slot>
            <x-slot name="description">Her gün için günün son ölçümü. Renkli bantlar iyi / iyileştirilmeli / kötü bölgelerini gösterir.</x-slot>
            @if ($trend['days'] > 0)
                <div x-data="{ m: 'score' }" style="display:grid;gap:.9rem">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:.75rem;align-items:center">
                        <div class="psr-sekme" role="group" aria-label="Metrik">
                            @foreach (['score', 'lcp', 'fcp', 'tbt', 'cls'] as $metric)
                                <button type="button" x-on:click="m = '{{ $metric }}'" x-bind:aria-pressed="(m === '{{ $metric }}').toString()" title="{{ $metricNames[$metric][1] }}">{{ $metricNames[$metric][0] }}</button>
                            @endforeach
                        </div>
                        <div class="psr-lejant">
                            <span><i style="background:var(--mob)"></i>Mobil</span>
                            <span><i style="background:var(--desk)"></i>Masaüstü</span>
                        </div>
                    </div>
                    @foreach ($trend['charts'] as $metric => $chart)
                        <div class="psr-grafik" x-show="m === '{{ $metric }}'" @if ($metric !== 'score') style="display:none" @endif wire:key="psr-trend-{{ $metric }}">
                            <svg viewBox="0 0 {{ $trend['w'] }} {{ $trend['h'] }}" role="img" aria-label="{{ $metricNames[$metric][1] }}: son {{ $trend['days'] }} gün, mobil ve masaüstü">
                                @foreach ($chart['bands'] as $band)
                                    <rect x="{{ $trend['l'] }}" y="{{ $band['y'] }}" width="{{ $trend['w'] - $trend['l'] - $trend['r'] }}" height="{{ max(0, $band['h']) }}" fill="var(--{{ $band['c'] }})" fill-opacity=".07" />
                                @endforeach
                                @foreach ($chart['ticks'] as $tick)
                                    <line x1="{{ $trend['l'] }}" x2="{{ $trend['w'] - $trend['r'] }}" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}" stroke="var(--line)" />
                                    <text x="{{ $trend['l'] - 8 }}" y="{{ $tick['y'] + 4 }}" text-anchor="end">{{ match ($metric) { 'score' => (int) round($tick['v']), 'cls' => number_format($tick['v'], 2, ',', '.'), 'tbt' => (int) round($tick['v']), default => number_format($tick['v'] / 1000, 1, ',', '.') } }}</text>
                                @endforeach
                                @foreach ($trend['xLabels'] as $xl)
                                    <text x="{{ $xl['x'] }}" y="{{ $trend['h'] - 8 }}" text-anchor="{{ count($trend['xLabels']) > 1 && $loop->first ? 'start' : (count($trend['xLabels']) > 1 && $loop->last ? 'end' : 'middle') }}">{{ $xl['label'] }}</text>
                                @endforeach
                                @foreach (['desktop' => 'var(--desk)', 'mobile' => 'var(--mob)'] as $strategy => $color)
                                    @php $pts = $chart['lines'][$strategy]; @endphp
                                    @if (count($pts) > 1)
                                        <polyline fill="none" stroke="{{ $color }}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"
                                                  points="{{ collect($pts)->map(fn ($p) => $p['x'].','.$p['y'])->implode(' ') }}" />
                                    @endif
                                    @foreach ($pts as $p)
                                        <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="{{ $loop->last ? 4.5 : 3 }}" fill="{{ $color }}" stroke="var(--psr-dot, #fff)" stroke-width="1.5">
                                            <title>{{ $deviceNames[$strategy] }} · {{ \Illuminate\Support\Carbon::parse($p['day'])->locale('tr')->translatedFormat('j F') }}: {{ $fmt($metric, $p['v']) }}</title>
                                        </circle>
                                    @endforeach
                                @endforeach
                            </svg>
                            <p style="font-size:.75rem;color:var(--muted);margin-top:.35rem">
                                {{ $metricNames[$metric][1] }} ·
                                @if ($metric === 'score') yüksek daha iyi (iyi ≥ 90) @else düşük daha iyi (iyi ≤ {{ $fmt($metric, $thresholds[$metric][0]) }}) @endif
                                @if ($metric !== 'score' && $metric !== 'cls' && $metric !== 'tbt') · eksen: saniye @elseif ($metric === 'tbt') · eksen: ms @endif
                            </p>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="psr-bos">Grafik için henüz ölçüm yok.</div>
            @endif
        </x-filament::section>

        {{-- 4. Gerçek kullanıcı verisi (CrUX) --}}
        @include('filament.pages.partials.crux-performance', ['fieldData' => $fieldData])

        {{-- 5. İyileştirme önerileri: tahmini kazanç çubukları --}}
        <div class="psr-izgara">
            @foreach ($deviceNames as $strategy => $label)
                @php
                    $items = collect($latest->get($strategy)['suggestions'] ?? [])->map(fn ($s) => $s + ['ms' => $savings($s)])->sortByDesc('ms')->values();
                    $maxMs = max(1, (int) $items->max('ms'));
                @endphp
                <x-filament::section wire:key="psr-oneri-{{ $strategy }}">
                    <x-slot name="heading">İyileştirme önerileri · {{ $label }}</x-slot>
                    <x-slot name="description">Tahmini süre kazancına göre sıralı</x-slot>
                    @if ($items->isNotEmpty())
                        <div class="psr-oneri">
                            @foreach ($items as $s)
                                <div class="psr-oneri-s">
                                    <div><span>{{ $s['title'] }}</span><span>{{ $s['ms'] > 0 ? '~'.number_format($s['ms'] / 1000, 2, ',', '.').' sn' : ($s['display'] ?: '—') }}</span></div>
                                    <div class="psr-oneri-bar"><i style="width:{{ $s['ms'] > 0 ? max(4, round($s['ms'] / $maxMs * 100)) : 4 }}%"></i></div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="psr-bos">{{ $latest->get($strategy) ? 'Süre kazandıracak bir öneri yok.' : 'Henüz ölçüm yok.' }}</div>
                    @endif
                </x-filament::section>
            @endforeach
        </div>

        {{-- 6. Ölçüm geçmişi --}}
        <x-filament::section collapsible>
            <x-slot name="heading">Ölçüm geçmişi</x-slot>
            <div style="overflow-x:auto">
                <table class="psr-tablo">
                    <thead><tr><th>Tarih</th><th>Cihaz</th><th>Puan</th><th>LCP</th><th>FCP</th><th>TBT</th><th>CLS</th></tr></thead>
                    <tbody>
                        @forelse ($history as $row)
                            <tr>
                                <td>{{ $when($row['at'], 'j M Y, H:i') }}</td>
                                <td><span class="psr-cihaz-et"><i style="background:{{ $row['strategy'] === 'mobile' ? 'var(--mob)' : 'var(--desk)' }}"></i>{{ $deviceNames[$row['strategy']] ?? $row['strategy'] }}</span></td>
                                <td><span class="psr-puan {{ $grade('score', $row['score'] ?? null) }}">{{ $row['score'] ?? '—' }}</span></td>
                                @foreach (['lcp', 'fcp', 'tbt', 'cls'] as $metric)
                                    @php $mg = $grade($metric, $row[$metric] ?? null); @endphp
                                    <td class="{{ $mg ? 'psr-t-'.$mg : '' }}">{{ $fmt($metric, $row[$metric] ?? null) }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="7" class="psr-bos">Kayıt bulunamadı.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
