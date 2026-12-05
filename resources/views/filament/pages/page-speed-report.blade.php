<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">Google PageSpeed Insights</x-slot>
            <p>Her gün 05.00 (Türkiye saati) ana sayfa mobil ve masaüstü olarak test edilir. Bunlar Lighthouse laboratuvar ölçümleridir; Search Console gerçek kullanıcı verileri değildir.</p>
            @unless ($configured)
                <p class="mt-3 text-warning-600">API anahtarı yapılandırılmamış.</p>
            @endunless
            @if ($latest->isEmpty())
                <p class="mt-3">Henüz ölçüm kaydı yok.</p>
            @endif
        </x-filament::section>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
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
                    <thead><tr><th class="p-2">Tarih</th><th class="p-2">Cihaz</th><th class="p-2">Puan</th><th class="p-2">LCP (sn)</th><th class="p-2">CLS</th><th class="p-2">TBT (ms)</th></tr></thead>
                    <tbody>
                        @forelse ($history as $row)
                            <tr class="border-t border-gray-200 dark:border-gray-700">
                                <td class="p-2">{{ $row['at'] }}</td><td class="p-2">{{ $row['strategy'] === 'mobile' ? 'Mobil' : 'Masaüstü' }}</td><td class="p-2">{{ $row['score'] }}</td>
                                <td class="p-2">{{ is_numeric($row['lcp'] ?? null) ? round($row['lcp'] / 1000, 2) : '—' }}</td><td class="p-2">{{ $row['cls'] ?? '—' }}</td><td class="p-2">{{ $row['tbt'] ?? '—' }}</td>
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
