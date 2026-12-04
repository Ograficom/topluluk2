@unless ($r6ServicesShown ?? false)
    @include('r6._hizmetler')
@endunless

{{-- Sitenin bölümleri ve sayfaları (dtf'nin sol sütununun altındaki gibi, simgeli). Sayfalar yönetim panelinden. --}}
@php
    $r6Sayfalar = collect($footerPages ?? [])->map(fn ($page) => ['slug' => $page->slug, 'title' => $page->title]);
    if ($r6Sayfalar->isEmpty()) {
        $r6Sayfalar = collect([['slug' => 'about', 'title' => 'Hakkında'], ['slug' => 'rules', 'title' => 'Kurallar'], ['slug' => 'privacy', 'title' => 'Gizlilik']]);
    }
    $r6Sayfalar = $r6Sayfalar->reject(fn ($page) => preg_match('/privacy|gizlilik|kvkk/i', $page['slug']) || mb_strtolower(trim($page['title']), 'UTF-8') === 'gizlilik');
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
    <a href="{{ route('advertisements.create') }}" @class(['aktif' => request()->routeIs('advertisements.*')])><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 640 640" aria-hidden="true" focusable="false"><path fill="currentColor" d="M128 128c-35.3 0-64 28.7-64 64v256c0 35.3 28.7 64 64 64h384c35.3 0 64-28.7 64-64V192c0-35.3-28.7-64-64-64zm352 120v144c0 13.3-10.7 24-24 24c-7.1 0-13.5-3.1-17.9-8c-10.2 5.1-21.8 8-34.1 8c-42 0-76-34-76-76s34-76 76-76c9.9 0 19.3 1.9 28 5.3V248c0-13.3 10.7-24 24-24s24 10.7 24 24m-48 92c0-15.5-12.5-28-28-28s-28 12.5-28 28s12.5 28 28 28s28-12.5 28-28m-208-68c-8.8 0-16 7.2-16 16v32h48v-32c0-8.8-7.2-16-16-16zm32 96h-48v24c0 13.3-10.7 24-24 24s-24-10.7-24-24V288c0-35.3 28.7-64 64-64h16c35.3 0 64 28.7 64 64v104c0 13.3-10.7 24-24 24s-24-10.7-24-24z"/></svg><span>Reklam ver</span></a>
    @foreach ($r6Sayfalar as $r6Sayfa)
        <a href="{{ route('pages.show', $r6Sayfa['slug']) }}" @class(['aktif' => request()->routeIs('pages.show') && request()->route('slug') === $r6Sayfa['slug']])><x-redesign.icon :name="$r6SayfaIkonu($r6Sayfa['slug'])" /><span>{{ $r6Sayfa['title'] }}</span></a>
    @endforeach
    <a href="{{ route('contacts') }}" @class(['aktif' => request()->routeIs('contacts')])><x-redesign.icon name="mail" /><span>İletişim</span></a>
</nav>
