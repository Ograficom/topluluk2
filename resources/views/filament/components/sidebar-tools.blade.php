@if (filament()->auth()->check())
    <div class="og-arac">
        <a class="og-dug" href="{{ url('/') }}" target="_blank" rel="noopener" title="Siteyi aç" aria-label="Siteyi aç"><x-filament::icon icon="heroicon-o-arrow-top-right-on-square" /></a>
        @livewire(\App\Livewire\AdminNotifications::class)
    </div>
@endif
