{{-- Ayarlar > Marka sayfasında seçilen üst çubuk rengi; yalnız açık temada. --}}
@if ($color)
    <style id="og-ust-renk">
        html:not(.dark){--og-header:{{ $color }}}
        @if (\App\Models\SiteSetting::isDarkColor($color))
        html:not(.dark) :is(.fi-topbar,.fi-sidebar-header){--og-ink:#fff;--og-muted:rgba(255,255,255,.8)}
        html:not(.dark) .fi-topbar .fi-theme-switcher{--og-muted:#595959}
        @endif
    </style>
@endif
