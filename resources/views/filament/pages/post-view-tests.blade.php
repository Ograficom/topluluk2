<x-filament-panels::page>
    @php
        $settings = \Illuminate\Support\Facades\DB::table('post_view_test_settings')->where('id', 1)->first();
        $totals = \Illuminate\Support\Facades\DB::table('post_view_test_counts');
        $rows = (clone $totals)->join('posts', 'posts.id', '=', 'post_view_test_counts.post_id')
            ->orderByDesc('post_view_test_counts.updated_at')->limit(30)
            ->get(['posts.title', 'posts.views', 'post_view_test_counts.simulated_views']);
    @endphp
    <x-filament::section>
        <x-slot name="heading">Test verisi — gerçek ziyaretçi değildir</x-slot>
        <p class="text-sm text-gray-500 dark:text-gray-400">Sentetik sayaçlar üretir. Post kartındaki toplam sayı yıldız işaretiyle belirtilir; simülasyon ayrıntıları istatistik penceresinde gösterilir; gerçek görüntüleme kaydı, sıralamalar, reklam ve ziyaretçi istatistikleri değişmez. Her çalışmada en fazla 100 gönderi işlenir; sistem varsayılan olarak kapalıdır.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div><p class="text-sm text-gray-500">Toplam test görüntülemesi</p><p class="text-2xl font-semibold">{{ number_format((clone $totals)->sum('simulated_views'), 0, ',', '.') }}</p></div>
            <div><p class="text-sm text-gray-500">Otomatik çalışma</p><p class="font-semibold">{{ $settings->enabled ? 'Açık' : 'Kapalı' }}</p><p class="text-sm text-gray-500">Son işlem: {{ $settings->last_run_at ?? 'Henüz çalışmadı' }}</p></div>
        </div>
    </x-filament::section>
    <form wire:submit="save" class="grid gap-4">
        {{ $this->form }}
        <div class="flex flex-wrap justify-end gap-3">
            <x-filament::button type="button" wire:click="runOnce" wire:loading.attr="disabled" color="gray">Kaydet ve bir kez test et</x-filament::button>
            <x-filament::button type="submit" wire:loading.attr="disabled">Ayarları kaydet</x-filament::button>
        </div>
    </form>
    <x-filament::section>
        <x-slot name="heading">Son test edilen gönderiler</x-slot>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead><tr class="border-b border-gray-200 dark:border-gray-700"><th class="p-3 text-start">Gönderi</th><th class="p-3 text-end">Gerçek</th><th class="p-3 text-end">Test</th></tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr class="border-b border-gray-200 dark:border-gray-700"><td class="p-3">{{ $row->title }}</td><td class="p-3 text-end">{{ number_format($row->views, 0, ',', '.') }}</td><td class="p-3 text-end">{{ number_format($row->simulated_views, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="p-4 text-center text-gray-500">Henüz test verisi yok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
