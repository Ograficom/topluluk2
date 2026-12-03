{{-- Ayarlar > Akış > Engellenenler: engellenen kullanıcılar ve engeli kaldırma (SettingsController@unblockUser). --}}
@include('settings._durum')
<section class="kart bolum-k ayar-b">
    @include('settings._bas', ['ust' => 'akis', 'baslik' => 'Engellenenler', 'aciklama' => 'Engellediğin kişilerin yazılarını ve yorumlarını görmezsin, onlar da sana yazamaz.'])
    @forelse ($blockedUsers as $r6Engelli)
        <div class="engelli">
            <a class="kim" href="{{ route('profiles.show', $r6Engelli->username ?: $r6Engelli->id) }}">
                <x-redesign.avatar :user="$r6Engelli" :size="40" />
                <span class="g"><b>{{ $r6Engelli->displayName() }}</b>@if ($r6Engelli->username)<span>{{ '@'.$r6Engelli->username }}</span>@endif</span>
            </a>
            <form method="POST" action="{{ route('settings.blocked-users.destroy', $r6Engelli) }}">
                @csrf
                @method('DELETE')
                <button class="gri" type="submit">Engeli kaldır</button>
            </form>
        </div>
    @empty
        <div class="bos-k"><x-redesign.icon name="user-x" /><b>Engellediğin kimse yok</b><span>Bir kullanıcıyı profilindeki menüden engelleyebilirsin.</span></div>
    @endforelse
</section>
