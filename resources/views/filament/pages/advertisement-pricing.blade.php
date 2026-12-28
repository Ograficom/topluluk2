<x-filament-panels::page>
    <x-filament::section>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold">Reklam oluşturma sayfası yayın durumu</span>
                    <x-filament::badge :color="$advertisementCreationEnabled ? 'success' : 'gray'">
                        {{ $advertisementCreationEnabled ? 'Açık' : 'Kapalı' }}
                    </x-filament::badge>
                </div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kapalıyken Reklam ver bağlantıları gizlenir ve yeni reklam başvuruları alınmaz. Mevcut reklamlar ve istatistikler korunur.</p>
            </div>
            <x-filament::button type="button" wire:click="toggleAdvertisementCreation" wire:loading.attr="disabled" wire:target="toggleAdvertisementCreation" :color="$advertisementCreationEnabled ? 'danger' : 'success'">
                {{ $advertisementCreationEnabled ? 'Reklam oluşturmayı kapat' : 'Reklam oluşturmayı aç' }}
            </x-filament::button>
        </div>
    </x-filament::section>

    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit">
            Fiyatı kaydet
        </x-filament::button>
    </form>
</x-filament-panels::page>
