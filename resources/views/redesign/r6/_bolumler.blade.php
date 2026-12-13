@unless ($r6ServicesShown ?? false)
    @include('r6._hizmetler')
@endunless

{{-- Sitenin bölümleri ve sayfaları (dtf'nin sol sütununun altındaki gibi, simgeli). Sayfalar yönetim panelinden. --}}
@php
    $r6Sayfalar = collect($footerPages ?? [])->map(fn ($page) => ['slug' => $page->slug, 'title' => $page->title]);
    if ($r6Sayfalar->isEmpty()) {
        $r6Sayfalar = collect([['slug' => 'about', 'title' => 'Hakkında'], ['slug' => 'rules', 'title' => 'Kurallar'], ['slug' => 'privacy-policy', 'title' => 'Gizlilik politikası'], ['slug' => 'advertising-policy', 'title' => 'Reklam politikası']]);
    }
    // Eski kısa "privacy" sayfası /page/privacy-policy'ye yönlenir; menüde tekrar göstermeyelim.
    $r6Sayfalar = $r6Sayfalar->reject(fn ($page) => $page['slug'] === 'privacy')->unique('slug');
    $r6SayfaIkonu = fn (string $slug) => match (true) {
        (bool) preg_match('/about|hakk|biz/i', $slug) => 'info',
        (bool) preg_match('/rule|kural|term|kosul|sozlesme/i', $slug) => 'scale',
        (bool) preg_match('/privacy|gizlilik|kvkk/i', $slug) => 'shield',
        (bool) preg_match('/cookie|cerez/i', $slug) => 'cookie',
        default => 'file-text',
    };
@endphp
<div class="nav-bas">{{ $brandName }}</div>
<nav class="nav" aria-label="{{ $brandName }}">
    @if (\App\Models\SiteSetting::advertisementCreationEnabled())
    <a href="{{ route('advertisements.create') }}" @class(['aktif' => request()->routeIs('advertisements.*')])><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="2" y="5" width="20" height="14" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.35"/><path d="M7.4 14.5 9.3 9.5l1.9 5M8.1 12.8h2.4M13.3 9.5v5h1.5a2.5 2.5 0 0 0 0-5z" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Reklam ver</span></a>
    @endif
    @foreach ($r6Sayfalar as $r6Sayfa)
        <a href="{{ route('pages.show', $r6Sayfa['slug']) }}" @class(['aktif' => request()->routeIs('pages.show') && request()->route('slug') === $r6Sayfa['slug']])><x-redesign.icon :name="$r6SayfaIkonu($r6Sayfa['slug'])" /><span>{{ $r6Sayfa['title'] }}</span></a>
    @endforeach
    <a href="{{ route('contacts') }}" @class(['aktif' => request()->routeIs('contacts')])><x-redesign.icon name="mail" /><span>İletişim</span></a>
</nav>
