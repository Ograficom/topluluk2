<x-filament-panels::page>
    <form wire:submit="save" class="protection-form">
        {{ $this->form }}

        <div class="protection-save">
            <x-filament::button type="submit" icon="heroicon-o-check">
                Koruma ayarlarını kaydet
            </x-filament::button>
        </div>
    </form>

    <style>
        .protection-intro {
            display:flex; align-items:flex-start; gap:14px; width:100%;
            margin:0 0 22px; padding:18px 20px; border:1px solid var(--og-line);
            border-radius:12px; background:var(--og-card);
        }
        .protection-intro-icon {
            display:flex; align-items:center; justify-content:center; flex:0 0 42px;
            width:42px; height:42px; border:1px solid var(--og-line); border-radius:10px;
            background:var(--og-card); color:var(--og-accent);
        }
        .protection-intro-icon svg { width:21px; height:21px; }
        .protection-intro h2 { margin:0; color:var(--og-ink); font-size:15px; font-weight:500; }
        .protection-intro p { margin:4px 0 0; color:var(--og-muted); font-size:13px; line-height:1.6; }
        .protection-form { width:100%; }
        .protection-form .fi-tabs {
            width:100% !important; max-width:100%; margin:0 0 20px !important;
            justify-content:flex-start !important;
        }
        .protection-form .fi-tabs nav,
        .protection-form [role="tablist"] {
            justify-content:flex-start !important; margin-inline:0 !important;
        }
        .protection-save {
            display:flex; justify-content:flex-end; width:100%;
            margin-top:20px; padding-top:18px; border-top:1px solid var(--og-line);
        }
        .dark .protection-intro { border-color:var(--og-line); background:var(--og-card); }
        .dark .protection-intro-icon { border-color:var(--og-line); background:var(--og-soft); color:var(--og-accent); }
        .dark .protection-intro h2 { color:var(--og-ink); }
        .dark .protection-intro p { color:var(--og-muted); }
        .dark .protection-save { border-color:var(--og-line); }
        @media(max-width:640px) {
            .protection-intro { padding:15px; gap:11px; }
            .protection-form .fi-tabs { overflow-x:auto; }
        }
    </style>
</x-filament-panels::page>
