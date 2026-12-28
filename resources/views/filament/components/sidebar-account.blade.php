@php($user = filament()->auth()->user())
@if ($user)
    <div class="og-hesap">
        <div class="og-hesap-arac">
            @if ($settingsUrl = \App\Support\AdminMenu::settingsUrl())
                <a @class(['og-ayar', 'acik' => \App\Support\AdminMenu::inSettings()]) href="{{ $settingsUrl }}"><x-filament::icon icon="heroicon-o-cog-6-tooth" />Ayarlar</a>
            @endif
            {{-- Filament'in tema düğmeleri, içinde durdukları menüyü kapatmak için close() çağırır; burada menü yok. --}}
            <div x-data="{ close() {} }"><x-filament-panels::theme-switcher /></div>
        </div>
        <div class="og-hesap-profil">
            <a href="{{ route('profiles.show', $user) }}" aria-label="Profil sayfana git">
                <img src="{{ $user->avatarUrl() }}" alt="" width="38" height="38">
                <span><b>{{ $user->displayName() }}</b><small>{{ $user->email }}</small></span>
            </a>
            <form action="{{ filament()->getLogoutUrl() }}" method="POST">
                @csrf
                <button type="submit" title="Oturumu kapat" aria-label="Oturumu kapat"><x-filament::icon icon="heroicon-o-arrow-right-start-on-rectangle" /></button>
            </form>
        </div>
    </div>
@endif
