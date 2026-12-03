{{-- Sol sütunun ve telefondaki hesap sayfasının ortak bölümleri: Hizmetler (config/redesign.php, "services") ve sitenin
     bölümleriyle sayfaları (simgeli, dtf'nin sol sütununun altındaki gibi). --}}
{{-- Hizmetler (dtf'nin "Servisler"i): config/redesign.php, "services". Shop henüz hazır olmasa da herkese görünür; diğer rotasız hizmetler yalnız yöneticiye görünür. --}}
@php
    $r6Hizmetler = collect(config('redesign.services', []))
        ->map(fn (array $s) => $s + ['exists' => \Illuminate\Support\Facades\Route::has($s['route'] ?? '')])
        ->filter(fn (array $s) => $s['exists'] || ($s['route'] ?? null) === 'shop' || auth()->user()?->is_admin);
@endphp
@if ($r6Hizmetler->isNotEmpty())
    <div class="nav-bas">Hizmetler</div>
    <nav class="nav hizmetler" aria-label="Hizmetler">
        @foreach ($r6Hizmetler as $r6Hizmet)
            <a @if ($r6Hizmet['exists']) href="{{ route($r6Hizmet['route']) }}" @elseif (($r6Hizmet['route'] ?? null) === 'shop') aria-disabled="true" title="Shop yakında açılacak" @else href="{{ url($r6Hizmet['path']) }}" @endif @class(['aktif' => $r6Hizmet['exists'] && request()->routeIs($r6Hizmet['route'], $r6Hizmet['route'].'.*')])>
                <x-redesign.icon :name="$r6Hizmet['icon']" />
                <span>{{ $r6Hizmet['name'] }}@if (! $r6Hizmet['exists'])<small class="gri-n" title="Hizmet yakında açılacak">Yakında</small>@elseif (filled($r6Hizmet['note']))<small>{{ $r6Hizmet['note'] }}</small>@endif</span>
            </a>
        @endforeach
    </nav>
@endif

{{-- Sitenin bölümleri ve sayfaları (dtf'nin sol sütununun altındaki gibi, simgeli). Sayfalar yönetim panelinden. --}}
@php
    $r6Sayfalar = collect($footerPages ?? [])->map(fn ($page) => ['slug' => $page->slug, 'title' => $page->title]);
    if ($r6Sayfalar->isEmpty()) {
        $r6Sayfalar = collect([['slug' => 'about', 'title' => 'Hakkında'], ['slug' => 'rules', 'title' => 'Kurallar'], ['slug' => 'privacy', 'title' => 'Gizlilik']]);
    }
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
    <a href="{{ route('tags.index') }}" @class(['aktif' => request()->routeIs('tags.*')])><x-redesign.icon name="hash" /><span>Etiketler</span></a>
    <a href="{{ route('members.index') }}" @class(['aktif' => request()->routeIs('members.index')])><x-redesign.icon name="users-round" /><span>Üyeler</span></a>
    <a href="{{ route('stats.index') }}" @class(['aktif' => request()->routeIs('stats.index')])><x-redesign.icon name="chart-column" /><span>İstatistikler</span></a>
    <a href="{{ route('advertisements.create') }}" @class(['aktif' => request()->routeIs('advertisements.*')])><x-redesign.icon name="megaphone" /><span>Reklam ver</span></a>
    @foreach ($r6Sayfalar as $r6Sayfa)
        <a href="{{ route('pages.show', $r6Sayfa['slug']) }}" @class(['aktif' => request()->routeIs('pages.show') && request()->route('slug') === $r6Sayfa['slug']])><x-redesign.icon :name="$r6SayfaIkonu($r6Sayfa['slug'])" /><span>{{ $r6Sayfa['title'] }}</span></a>
    @endforeach
    <a href="{{ route('contacts') }}" @class(['aktif' => request()->routeIs('contacts')])><x-redesign.icon name="mail" /><span>İletişim</span></a>
    <a href="{{ route('rss.all') }}"><x-redesign.icon name="rss" /><span>RSS</span></a>
</nav>
