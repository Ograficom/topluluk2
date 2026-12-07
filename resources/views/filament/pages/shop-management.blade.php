<x-filament-panels::page>
    <div class="mx-auto grid w-full max-w-5xl gap-6">
        <x-filament::section>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold">Shop yayın durumu</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Mağaza, ürün sayfaları, menü bağlantısı ve ana akıştaki ürünler birlikte açılır veya kapanır.</p>
                    <x-filament::badge :color="$shopEnabled ? 'success' : 'gray'">
                        {{ $shopEnabled ? 'Açık' : 'Kapalı' }}
                    </x-filament::badge>
                </div>
                <x-filament::button type="button" wire:click="toggleShop" wire:loading.attr="disabled" wire:target="toggleShop" :color="$shopEnabled ? 'danger' : 'success'">
                    {{ $shopEnabled ? 'Shop’u kapat' : 'Shop’u aç' }}
                </x-filament::button>
            </div>
        </x-filament::section>
        <form wire:submit="save" class="grid gap-5">
            {{ $this->form }}
            <div class="flex justify-end">
                <x-filament::button type="submit">Değişiklikleri kaydet</x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
