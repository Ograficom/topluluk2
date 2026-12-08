<x-filament-panels::page>
    <div wire:poll.5s class="space-y-6" style="display:grid;gap:1rem">
        <x-filament::section>
            <x-slot name="heading">Google PageSpeed Insights</x-slot>
            <p>Her gün 08.00 (Türkiye saati) ana sayfa mobil ve masaüstü olarak test edilir. Gerçek kullanıcı deneyimleri Chrome UX Report (CrUX), laboratuvar ölçümleri Lighthouse üzerinden ayrı ayrı gösterilir.</p>
            @unless ($configured)
                <p class="mt-3 text-warning-600">API anahtarı yapılandırılmamış.</p>
            @endunless
            @if ($requested)
                <p class="mt-3">Test başlatılıyor…</p>
            @elseif ($running)
                <p class="mt-3">Mobil ve masaüstü ölçümleri çalışıyor…</p>
            @elseif ($launchFailed)
                <p class="mt-3 text-danger-600">Test işlemi başlamadı. PHP CLI ve sunucu işlem izinlerini kontrol edin. Yeniden test edebilirsiniz.</p>
            @elseif (($status['state'] ?? null) === 'running')
                <p class="mt-3 text-warning-600">Önceki test tamamlanamadı. Yeniden test edebilirsiniz.</p>
            @elseif (($status['state'] ?? null) === 'completed')
                <p class="mt-3">Son test tamamlandı.</p>
            @elseif (($status['state'] ?? null) === 'failed')
                <p class="mt-3 text-danger-600">Son test tamamen veya kısmen başarısız oldu.</p>
                @foreach ($status['errors'] ?? [] as $device => $error)
                    <p class="text-sm">{{ ['mobile' => 'Mobil', 'desktop' => 'Masaüstü', 'report' => 'Rapor'][$device] ?? 'Test' }}: {{ $error }}</p>
                @endforeach
            @endif
            @if (!empty($status['at']))
                <p class="text-sm">Son durum: {{ \Illuminate\Support\Carbon::parse($status['at'])->timezone('Europe/Istanbul')->format('d.m.Y H:i:s') }}</p>
            @endif
            @if ($historyError)
                <p class="text-danger-600">Ölçüm geçmişi okunamadı. Dosya izinlerini veya JSON kaydını kontrol edin.</p>
            @endif
            @if ($latest->isEmpty())
                <p class="mt-3">Henüz ölçüm kaydı yok.</p>
            @endif
        </x-filament::section>
        @include('filament.pages.partials.crux-performance', ['fieldData' => $fieldData])
        <h2 style="font-size:1.1rem;font-weight:600;margin-top:.5rem">Performans sorunlarını teşhis edin · Lighthouse</h2>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:1rem">
            @foreach (['mobile' => 'Mobil', 'desktop' => 'Masaüstü'] as $strategy => $label)
                @php
                    $row = $latest->get($strategy);
                @endphp
                <x-filament::section>
                    <x-slot name="heading">{{ $label }}</x-slot>
                    @if ($row)
                        <div class="text-3xl font-bold">{{ $row['score'] }} / 100</div>
                        <p class="text-sm text-gray-500">{{ $row['at'] }}</p>
                        <dl class="mt-4 space-y-2">
                            <div>LCP: {{ is_numeric($row['lcp'] ?? null) ? number_format($row['lcp'] / 1000, 2, ',', '.') . ' sn' : '—' }}</div>
                            <div>CLS: {{ is_numeric($row['cls'] ?? null) ? number_format($row['cls'], 3, ',', '.') : '—' }}</div>
                            <div>TBT: {{ is_numeric($row['tbt'] ?? null) ? round($row['tbt']) . ' ms' : '—' }}</div>
                            <div>FCP: {{ is_numeric($row['fcp'] ?? null) ? number_format($row['fcp'] / 1000, 2, ',', '.') . ' sn' : '—' }}</div>
                        </dl>
                        <h3 class="mt-4 font-semibold">İyileştirme önerileri</h3>
                        @forelse ($row['suggestions'] ?? [] as $suggestion)
                            <p class="mt-2 text-sm">{{ $suggestion['title'] }} — {{ $suggestion['display'] }}</p>
                        @empty
                            <p class="text-sm text-gray-500">Süre tasarrufu önerisi bulunmadı.</p>
                        @endforelse
                    @else
                        <p>Henüz sonuç yok.</p>
                    @endif
                </x-filament::section>
            @endforeach
        </div>
        <x-filament::section>
            <x-slot name="heading">Son 30 ölçüm</x-slot>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead><tr><th class="p-2" style="padding:0.5rem 0.75rem;white-space:nowrap">Tarih</th><th class="p-2" style="padding:0.5rem 0.75rem;white-space:nowrap">Cihaz</th><th class="p-2" style="padding:0.5rem 0.75rem;white-space:nowrap">Puan</th><th class="p-2" style="padding:0.5rem 0.75rem;white-space:nowrap">LCP (sn)</th><th class="p-2" style="padding:0.5rem 0.75rem;white-space:nowrap">CLS</th><th class="p-2" style="padding:0.5rem 0.75rem;white-space:nowrap">TBT (ms)</th></tr></thead>
                    <tbody>
                        @forelse ($history as $row)
                            <tr class="border-t border-gray-200 dark:border-gray-700">
                                <td class="p-2" style="padding:0.5rem 0.75rem;white-space:nowrap">{{ $row['at'] }}</td><td class="p-2" style="padding:0.5rem 0.75rem;white-space:nowrap">{{ $row['strategy'] === 'mobile' ? 'Mobil' : 'Masaüstü' }}</td><td class="p-2" style="padding:0.5rem 0.75rem;white-space:nowrap">{{ $row['score'] }}</td>
                                <td class="p-2" style="padding:0.5rem 0.75rem;white-space:nowrap">{{ is_numeric($row['lcp'] ?? null) ? round($row['lcp'] / 1000, 2) : '—' }}</td><td class="p-2" style="padding:0.5rem 0.75rem;white-space:nowrap">{{ $row['cls'] ?? '—' }}</td><td class="p-2" style="padding:0.5rem 0.75rem;white-space:nowrap">{{ $row['tbt'] ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-3">Kayıt bulunamadı.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
