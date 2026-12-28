@if (filament()->auth()->check())
    <div class="og-arac">
        <a class="og-dug og-siteyi-ac" href="{{ url('/') }}" target="_blank" rel="noopener" title="Siteyi aç" aria-label="Siteyi aç"><x-filament::icon icon="heroicon-o-arrow-top-right-on-square" /><span>Siteyi aç</span></a>
        @livewire(\App\Livewire\AdminNotifications::class)
    </div>
@endif
