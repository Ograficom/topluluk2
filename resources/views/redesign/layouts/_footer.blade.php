{{-- Sol sütunun altı (dtf gibi): uygulama QR kodu ve mağaza düğmeleri, sosyal bağlantılar, telif. Sayfa bağlantıları
     üstte, marka bölümünde. Yıl ve sosyal bağlantılar yönetim panelinden (AppServiceProvider); mağaza adresleri
     config/redesign.php'de ("app"), eski düzendeki mağaza düğmeleriyle aynı. --}}
@php($r6Qr = \App\Support\RedesignData::appQrSvg())
<div class="sol-alt footer">
    @if ($r6Qr)
        <a class="qr" href="{{ route('redesign.app') }}" target="_blank" rel="noopener noreferrer" aria-label="Uygulamayı indir">
            {!! $r6Qr !!}
            <img src="{{ $brandLogoUrl ?? asset('assets/img/meta/logo.svg') }}" alt="" width="16" height="16" onerror="this.remove()">
        </a>
        <p class="qr-not">Uygulamamızı yüklemek için QR kod.</p>
    @endif
    <nav class="magaza" aria-label="Uygulama ve sosyal medya">
        <a href="{{ config('redesign.app.android') }}" target="_blank" rel="noopener noreferrer" aria-label="Google Play" title="Google Play">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M4 3L21 12 4 21Z"/><path d="M4 3L16 15M4 21L16 9"/></svg>
        </a>
        <a href="{{ config('redesign.app.ios') }}" target="_blank" rel="noopener noreferrer" aria-label="App Store" title="App Store">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.05 12.54c.03 3.18 2.79 4.24 2.82 4.25-.02.08-.44 1.52-1.45 3-.88 1.28-1.79 2.55-3.23 2.58-1.41.03-1.87-.84-3.49-.84-1.61 0-2.11.81-3.45.87-1.39.05-2.45-1.39-3.34-2.67-1.82-2.62-3.21-7.41-1.34-10.64.93-1.6 2.58-2.61 4.37-2.64 1.36-.03 2.64.92 3.48.92.83 0 2.39-1.14 4.03-.97.68.03 2.6.28 3.84 2.08-.1.06-2.29 1.33-2.24 4.06zM14.4 4.65C15.14 3.75 15.64 2.5 15.5 1.25c-1.07.04-2.37.71-3.14 1.61-.69.79-1.3 2.06-1.14 3.28 1.2.09 2.43-.61 3.18-1.49z"/></svg>
        </a>
        @foreach (['instagram' => ['Instagram', 'instagram'], 'telegram' => ['Telegram', 'send'], 'threads' => ['Threads', 'at-sign']] as $network => [$label, $icon])
            @if (filled($footerSocialLinks[$network] ?? null))
                <a href="{{ $footerSocialLinks[$network] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }}" title="{{ $label }}"><x-redesign.icon :name="$icon" /></a>
            @endif
        @endforeach
    </nav>
    <span class="telif">{{ $brandName }} &copy;&nbsp;{{ $footerYear }}</span>
</div>
