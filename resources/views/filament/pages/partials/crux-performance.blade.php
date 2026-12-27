<x-filament::section>
    <x-slot name="heading">Gerçek kullanıcılarınızın nelerle karşılaştığını görün</x-slot>
    <div x-data="{ device: 'mobile', scope: 'url' }" style="display:grid;gap:1rem">
        <div style="display:flex;gap:1rem;flex-wrap:wrap;justify-content:space-between;align-items:center">
            <div role="group" aria-label="Cihaz" style="display:flex;gap:.5rem">
                <x-filament::button size="sm" color="gray" x-on:click="device = 'mobile'" x-bind:aria-pressed="device === 'mobile'" x-bind:style="device === 'mobile' ? 'outline:2px solid #3b82f6' : ''">Mobil</x-filament::button>
                <x-filament::button size="sm" color="gray" x-on:click="device = 'desktop'" x-bind:aria-pressed="device === 'desktop'" x-bind:style="device === 'desktop' ? 'outline:2px solid #3b82f6' : ''">Masaüstü</x-filament::button>
            </div>
            <div role="group" aria-label="Veri kapsamı" style="display:flex;gap:.5rem">
                <x-filament::button size="sm" color="gray" x-on:click="scope = 'url'" x-bind:aria-pressed="scope === 'url'" x-bind:style="scope === 'url' ? 'outline:2px solid #3b82f6' : ''">Bu URL</x-filament::button>
                <x-filament::button size="sm" color="gray" x-on:click="scope = 'origin'" x-bind:aria-pressed="scope === 'origin'" x-bind:style="scope === 'origin' ? 'outline:2px solid #3b82f6' : ''">Kaynak</x-filament::button>
            </div>
        </div>

        @foreach (['mobile', 'desktop'] as $device)
            @foreach (['url', 'origin'] as $scope)
                @php
                    $record = $fieldData[$device][$scope] ?? [];
                    $metrics = $record['metrics'] ?? [];
                    $assessment = $record['assessment'] ?? 'insufficient';
                    $colors = ['good' => '#0cce6b', 'needs-improvement' => '#ffa400', 'poor' => '#ff4e42'];
                    $labels = ['good' => 'İyi', 'needs-improvement' => 'İyileştirme gerekli', 'poor' => 'Kötü'];
                @endphp
                <div wire:key="crux-{{ $device }}-{{ $scope }}" x-show="device === '{{ $device }}' && scope === '{{ $scope }}'" @if ($device !== 'mobile' || $scope !== 'url') style="display:none" @endif>
                    @if (($record['state'] ?? null) === 'available')
                        <div style="text-align:center;padding:1.25rem 0 2rem">
                            <div style="font-size:1rem;font-weight:600">
                                Önemli Web Verileri Değerlendirmesi:
                                <span style="color:{{ ['passed' => '#16a34a', 'failed' => '#dc2626', 'insufficient' => 'var(--og-muted)'][$assessment] ?? 'var(--og-muted)' }}">
                                    {{ ['passed' => 'Başarılı', 'failed' => 'Başarısız oldu', 'insufficient' => 'Yetersiz veri'][$assessment] ?? 'Yetersiz veri' }}
                                </span>
                            </div>
                        </div>
                        @foreach ([['LCP', 'INP', 'CLS'], ['FCP', 'TTFB']] as $index => $group)
                            @if ($index === 1)
                                <div style="border-top:1px solid rgba(128,128,128,.24);margin-top:1.5rem;padding:1rem 0;font-size:.8rem;font-weight:600">DİKKATE DEĞER DİĞER METRİKLER</div>
                            @endif
                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr));gap:1.5rem">
                                @foreach ($group as $short)
                                    @php $metric = $metrics[$short] ?? null; @endphp
                                    <div>
                                        <div style="display:flex;align-items:center;gap:.4rem;font-weight:500;font-size:.9rem">
                                            <span aria-hidden="true" style="background:{{ $colors[$metric['grade'] ?? ''] ?? '#94a3b8' }};width:.6rem;height:.6rem;border-radius:{{ $metric && $metric['grade'] === 'needs-improvement' ? '1px' : '50%' }};flex:none"></span>
                                            {{ $metric['name'] ?? $short }} ({{ $short }})
                                        </div>
                                        @if ($metric)
                                            @php
                                                $value = match ($metric['unit']) {
                                                    'seconds' => number_format($metric['value'] / 1000, 2, ',', '.') . ' sn.',
                                                    'ms' => number_format($metric['value'], 0, ',', '.') . ' ms.',
                                                    default => number_format($metric['value'], 2, ',', '.'),
                                                };
                                                $hist = $metric['histogram'] ?? [];
                                            @endphp
                                            <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin:.6rem 0;color:{{ $colors[$metric['grade']] }}">
                                                <span style="font-size:.75rem">{{ $labels[$metric['grade']] }}</span>
                                                <strong style="font-size:1.15rem">{{ $value }}</strong>
                                            </div>
                                            @if (count($hist) === 3)
                                                <div role="img" aria-label="İyi: %{{ round($hist[0], 1) }}, iyileştirme gerekli: %{{ round($hist[1], 1) }}, kötü: %{{ round($hist[2], 1) }}" style="position:relative;padding-top:.4rem">
                                                    <span aria-hidden="true" style="position:absolute;left:75%;top:0;width:1px;height:.85rem;background:var(--og-muted)"></span>
                                                    <div style="display:flex;height:5px;border-radius:3px;overflow:hidden">
                                                        @foreach (array_values($colors) as $i => $color)
                                                            <span title="{{ array_values($labels)[$i] }}: %{{ round($hist[$i], 1) }}" style="width:{{ $hist[$i] }}%;background:{{ $color }}"></span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                <details style="font-size:.75rem;margin-top:.5rem">
                                                    <summary style="cursor:pointer">Dağılımı göster</summary>
                                                    @foreach (array_values($labels) as $i => $label)
                                                        <div>{{ $label }}: %{{ number_format($hist[$i], 1, ',', '.') }}</div>
                                                    @endforeach
                                                </details>
                                            @endif
                                        @else
                                            <p style="margin:.75rem 0;font-size:.85rem">Yetersiz veri</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                        <div style="background:rgba(128,128,128,.075);border-radius:.5rem;padding:1rem;margin-top:1.5rem;display:flex;flex-wrap:wrap;gap:.75rem 2rem;font-size:.8rem">
                            <span>Son 28 günlük dönem @if (!empty($record['period']['first']) && !empty($record['period']['last'])) ({{ $record['period']['first'] }} – {{ $record['period']['last'] }}) @endif</span>
                            <span>{{ $device === 'mobile' ? 'Mobil cihazlar' : 'Masaüstü cihazlar' }}</span>
                            <span>{{ $scope === 'url' ? 'https://ografi.com/' : 'Tüm site (https://ografi.com)' }}</span>
                            <span>Chrome Kullanıcı Deneyimi Raporu • 75. yüzdelik</span>
                        </div>
                    @else
                        <p style="padding:1rem 0">{{ $record['message'] ?? 'Henüz gerçek kullanıcı verisi alınmadı. Şimdi test et butonuyla güncelleyebilirsiniz.' }}</p>
                    @endif
                    @if (!empty($record['checked_at']))
                        <p style="font-size:.75rem;opacity:.75;margin-top:.6rem">Son sorgu: {{ \Illuminate\Support\Carbon::parse($record['checked_at'])->timezone('Europe/Istanbul')->format('d.m.Y H:i') }}</p>
                    @endif
                </div>
            @endforeach
        @endforeach
    </div>
</x-filament::section>
