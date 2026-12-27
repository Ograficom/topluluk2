<x-filament-panels::page>
    <style>
        .santral-editor-toolbar {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            width: 100%;
            margin: 0 0 14px;
        }
        .santral-editor-toolbar .fi-btn {
            width: auto !important;
            flex: 0 0 auto;
        }
        .santral-editor-intro {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 22px;
            padding: 20px 22px;
            border:0;
            border-radius:20px;
            background: var(--og-card);
        }
        .santral-editor-intro__title {
            margin: 0;
            color: var(--og-ink);
            font-size: 15px;
            font-weight:500;
            line-height: 1.5;
        }
        .santral-editor-intro__description {
            margin: 5px 0 0;
            color: var(--og-muted);
            font-size: 13px;
            line-height: 1.6;
        }
        .santral-editor-savebar {
            position: sticky;
            bottom: 12px;
            z-index: 20;
            display: flex;
            justify-content: flex-end;
            margin-top: 24px;
            padding: 12px 14px;
            border: 1px solid var(--og-line);
            border-radius:20px;
            background: var(--og-card);
            box-shadow:none;
            backdrop-filter: blur(12px);
        }
        .dark .santral-editor-intro {
            border-color: var(--og-line);
            background: var(--og-card);
        }
        .dark .santral-editor-intro__title {
            color: var(--og-ink);
        }
        .dark .santral-editor-intro__description {
            color: var(--og-muted);
        }
        .dark .santral-editor-savebar {
            border-color: var(--og-line);
            background: var(--og-card);
            box-shadow:none;
        }
        @media (max-width: 640px) {
            .santral-editor-toolbar {
                margin-bottom: 10px;
            }
            .santral-editor-intro {
                align-items: flex-start;
                flex-direction: column;
                padding: 16px;
            }
            .santral-editor-savebar {
                bottom: 8px;
            }
        }
    </style>

    <x-filament::section>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold">Santral yayın durumu</span>
                    <x-filament::badge :color="$santralEnabled ? 'success' : 'gray'">
                        {{ $santralEnabled ? 'Açık' : 'Kapalı' }}
                    </x-filament::badge>
                </div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kapalıyken Santral bağlantısı gizlenir ve sayfa erişime kapanır. İçerikler korunur.</p>
            </div>
            <x-filament::button type="button" wire:click="toggleSantral" wire:loading.attr="disabled" wire:target="toggleSantral" :color="$santralEnabled ? 'danger' : 'success'">
                {{ $santralEnabled ? 'Santral’i kapat' : 'Santral’i aç' }}
            </x-filament::button>
        </div>
    </x-filament::section>

    @if ($santralEnabled)
    <div class="santral-editor-toolbar">
        <x-filament::button
            tag="a"
            :href="url('/santral')"
            target="_blank"
            color="gray"
            icon="heroicon-o-arrow-top-right-on-square"
            size="sm"
        >
            Sayfayı önizle
        </x-filament::button>
    </div>
    @endif

    <form wire:submit="save">
        {{ $this->form }}

        <div class="santral-editor-savebar">
            <x-filament::button type="submit" icon="heroicon-o-check">
                Değişiklikleri kaydet
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
