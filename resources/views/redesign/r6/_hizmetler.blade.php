{{-- Sol sütunun ve telefondaki hesap sayfasının ortak bölümleri: Hizmetler (config/redesign.php, "services") ve sitenin
     bölümleriyle sayfaları (simgeli, dtf'nin sol sütununun altındaki gibi). --}}
{{-- Hizmetler (dtf'nin "Servisler"i): config/redesign.php, "services". Shop ve Santral yalnız etkinleştirildiğinde görünür; diğer rotasız hizmetler yalnız yöneticiye görünür. --}}
@php
    $r6Hizmetler = collect(config('redesign.services', []))
        ->filter(fn (array $s) => ($s['route'] ?? null) !== 'shop' || \App\Models\ShopSetting::isPublicEnabled())
        ->filter(fn (array $s) => ($s['route'] ?? null) !== 'santral' || \App\Models\SantralPageSetting::isPublicEnabled())
        ->map(fn (array $s) => $s + ['exists' => \Illuminate\Support\Facades\Route::has($s['route'] ?? '')])
        ->filter(fn (array $s) => $s['exists'] || ($s['route'] ?? null) === 'shop' || auth()->user()?->is_admin);
@endphp
@if ($r6Hizmetler->isNotEmpty())
    <div class="nav-bas">Hizmetler</div>
    <nav class="nav hizmetler" aria-label="Hizmetler">
        @foreach ($r6Hizmetler as $r6Hizmet)
            <a @if ($r6Hizmet['exists']) href="{{ route($r6Hizmet['route']) }}" @elseif (($r6Hizmet['route'] ?? null) === 'shop') aria-disabled="true" title="Shop yakında açılacak" @else href="{{ url($r6Hizmet['path']) }}" @endif @class(['aktif' => $r6Hizmet['exists'] && request()->routeIs($r6Hizmet['route'], $r6Hizmet['route'].'.*')])>
                <x-redesign.icon :name="$r6Hizmet['icon']" />
                <span>{{ $r6Hizmet['name'] }}@if (! $r6Hizmet['exists'])<small class="gri-n" title="Hizmet yakında açılacak">Yakında</small>@elseif (filled($r6Hizmet['note'] ?? null))<small @class(['shop-opening-note' => ($r6Hizmet['route'] ?? null) === 'shop'])>{{ $r6Hizmet['note'] }}</small>@endif</span>
            </a>
        @endforeach
    </nav>
@endif

