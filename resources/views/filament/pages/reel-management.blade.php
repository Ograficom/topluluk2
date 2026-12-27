<x-filament-panels::page>
    <style>
        .ra{display:grid;gap:20px}
        .ra-kart{overflow:hidden;border:0;border-radius:20px;background:var(--og-card)}
        .ra-bas{padding:18px 22px;border-bottom:1px solid var(--og-line)}
        .ra-bas h3{margin:0;font-size:15px;font-weight:500;color:var(--og-ink)}
        .ra-bas p{margin:5px 0 0;font-size:13px;line-height:1.6;color:var(--og-muted)}
        .ra-ic{padding:20px 22px}
        .ra-form{display:flex;flex-wrap:wrap;align-items:flex-end;gap:14px}
        .ra-form > label{flex:1 1 220px;min-width:0}
        .ra-form > label.kisa{flex:0 1 150px}
        .ra-form label > span,.ra-anahtar label > span{display:block;margin-bottom:6px;font-size:13px;font-weight:500;color:var(--og-ink)}
        .ra input,.ra select{width:100%;min-height:42px;padding:8px 12px;border:1px solid var(--og-line);border-radius:9px;background:var(--og-card);color:var(--og-ink);font-size:13px}
        .ra input:focus,.ra select:focus{border-color:var(--og-line);outline:0;box-shadow:0 0 0 3px rgba(37,99,235,.1)}
        .ra-not{margin-top:14px;padding:11px 13px;border-radius:10px;background:var(--og-soft);font-size:13px;line-height:1.65;color:var(--og-ink)}
        .ra-not code{overflow-wrap:anywhere}
        .ra-hata{flex-basis:100%;margin:6px 0 0;font-size:13px;line-height:1.5;color:#b91c1c}
        .ra-satir{display:flex;flex-wrap:wrap;align-items:center;gap:12px;padding:14px 22px;border-bottom:1px solid var(--og-line)}
        .ra-satir:last-child{border-bottom:0}
        .ra-satir img,.ra-bosluk{flex:none;width:44px;height:58px;border-radius:8px;object-fit:cover;background:var(--og-chip)}
        .ra-bilgi{flex:1 1 220px;min-width:0}
        .ra-bilgi strong{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:13px;color:var(--og-ink)}
        .ra-bilgi small{display:block;margin-top:3px;font-size:12px;color:var(--og-muted)}
        .ra-rozet{padding:4px 9px;border-radius:99px;background:var(--og-chip);color:#16804d;font-size:12px;font-weight:500}
        .ra-rozet.kapali{background:var(--og-chip);color:var(--og-muted)}
        .ra-eylem{display:flex;flex-wrap:wrap;gap:6px}
        .ra-anahtar{display:flex;flex-basis:100%;align-items:flex-end;gap:8px}
        .ra-anahtar label{flex:0 1 360px;min-width:0}
        .ra :is(.ra-form,.ra-anahtar) > button{flex:none;min-height:42px;white-space:nowrap}
        .ra-ic + .ra-satir{border-top:1px solid var(--og-line)}
        .ra-rozet{flex:none;white-space:nowrap}
        .ra-sayfa{padding:16px 22px}
        .ra-yok{padding:26px;text-align:center;font-size:13px;color:var(--og-muted)}
        .dark .ra-kart{border-color:var(--og-line);background:var(--og-card)}
        .dark .ra-bas,.dark .ra-satir{border-color:var(--og-line)}
        .dark .ra-bas h3,.dark .ra-bilgi strong{color:var(--og-ink)}
        .dark .ra-form label > span,.dark .ra-anahtar label > span{color:var(--og-ink)}
        .dark .ra input,.dark .ra select{border-color:var(--og-line);background:var(--og-card);color:var(--og-ink)}
        .dark .ra-ic + .ra-satir{border-color:var(--og-line)}
        .dark .ra-bas p,.dark .ra-bilgi small,.dark .ra-yok{color:var(--og-muted)}
        .dark .ra-hata{color:#fca5a5}
        .dark .ra-satir img,.dark .ra-bosluk{background:var(--og-chip)}
        .dark .ra-not{background:var(--og-card);color:var(--og-ink)}
        .dark .ra-rozet{background:#12301f;color:#86efac}
        .dark .ra-rozet.kapali{background:var(--og-chip);color:var(--og-muted)}
        @media(max-width:640px){
            .ra-ic,.ra-bas,.ra-satir,.ra-sayfa{padding-left:15px;padding-right:15px}
            .ra-form > label,.ra-form > label.kisa,.ra-form > button{flex:1 1 100%!important}
            .ra-anahtar label{flex:1 1 0}
            .ra-satir > :is(img,.ra-bosluk) + .ra-bilgi{flex-basis:calc(100% - 56px)}
            .ra-satir > .ra-eylem{margin-left:auto;justify-content:flex-end}
        }
    </style>

    <div class="ra">
        @unless ($this->ready())
        <section class="ra-kart">
            <header class="ra-bas">
                <h3>Reels'in veritabanı güncellenmeli</h3>
                <p>Aşağıdaki düğme yalnız Reels tablolarını oluşturur ya da günceller; mevcut verilere dokunmaz.</p>
            </header>
            <div class="ra-ic"><x-filament::button icon="heroicon-o-wrench-screwdriver" wire:click="installTables" wire:loading.attr="disabled">Şimdi kur</x-filament::button></div>
        </section>
        @else
        <section class="ra-kart">
            <header class="ra-bas">
                <h3>Ografi profili</h3>
                <p>Aşağıdan ekleyeceğiniz video ve kanallar sitede bu üyenin adı, fotoğrafı ve profil bağlantısıyla görünür.</p>
            </header>
            <div class="ra-ic ra-form">
                <label><span>Kullanıcı adı</span><input type="text" wire:model="profile" maxlength="100" autocomplete="off" placeholder="@kullaniciadi"></label>
                @error('profile')<p class="ra-hata">{{ $message }}</p>@enderror
            </div>
        </section>

        <section class="ra-kart">
            <header class="ra-bas">
                <h3>Bağlantıyla reels ekle</h3>
                <p>YouTube, Instagram, Facebook, TikTok ya da X video bağlantısını yapıştırın; hemen Reels akışında yayınlanır.</p>
            </header>
            <form wire:submit="addReel" class="ra-ic ra-form">
                <label><span>Video bağlantısı</span><input type="url" wire:model="reelUrl" maxlength="2048" required placeholder="https://www.youtube.com/shorts/…"></label>
                <x-filament::button type="submit" icon="heroicon-o-plus">Ekle</x-filament::button>
                @error('reelUrl')<p class="ra-hata">{{ $message }}</p>@enderror
            </form>
        </section>

        <section class="ra-kart">
            <header class="ra-bas">
                <h3>Kanaldan otomatik çek</h3>
                <p>Eklenen kanallar 15 dakikada bir kontrol edilir (X saatte bir). Yeni videolar kendiliğinden yayınlanır.</p>
            </header>
            <div class="ra-ic">
                <form wire:submit="addSource" class="ra-form">
                    <label class="kisa"><span>Platform</span>
                        <select wire:model.live="platform">
                            @foreach (\App\Support\ReelLink::PLATFORMS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                        </select>
                    </label>
                    <label><span>Kanal adresi ya da kullanıcı adı</span><input type="text" wire:model="channel" maxlength="300" required placeholder="{{ $platform === 'youtube' ? 'https://www.youtube.com/@kanal' : '@kullaniciadi' }}"></label>
                    @if (in_array($platform, ['instagram', 'facebook', 'x'], true))
                        <label><span>{{ $platform === 'x' ? 'Bearer token' : 'Erişim anahtarı (access token)' }}</span><input type="password" wire:model="accessToken" maxlength="2000" autocomplete="off" required></label>
                    @elseif ($platform === 'youtube')
                        <label><span>API anahtarı (isteğe bağlı, önerilir)</span><input type="password" wire:model="accessToken" maxlength="2000" autocomplete="off"></label>
                    @elseif ($platform === 'tiktok')
                        <label><span>Client key</span><input type="text" wire:model="clientKey" maxlength="200" autocomplete="off" required></label>
                        <label><span>Client secret</span><input type="password" wire:model="clientSecret" maxlength="200" autocomplete="off" required></label>
                    @endif
                    <x-filament::button type="submit" icon="heroicon-o-plus" wire:loading.attr="disabled" wire:target="addSource">Kanalı ekle</x-filament::button>
                    @foreach (['channel', 'accessToken', 'clientKey', 'clientSecret'] as $field)@error($field)<p class="ra-hata">{{ $message }}</p>@enderror @endforeach
                </form>
                <div class="ra-not">
                    @switch($platform)
                        @case('youtube')
                            Kanalın en yeni 15 Shorts videosu gelir. Anahtarsız da çalışır, ama YouTube'un anahtarsız akışı sık kesilir. Kesintisiz çalışması için Google Cloud Console'da YouTube Data API v3'ü açıp ücretsiz bir API anahtarı oluşturun.
                            @break
                        @case('instagram')
                            Meta uygulamanızdan alınan anahtar gerekir. Instagram ile giriş anahtarı (IG…) yalnız kendi hesabınızı okur; Facebook ile giriş anahtarı, sayfanıza bağlı işletme hesabı üzerinden başka işletme/içerik üreticisi hesaplarını da okuyabilir.
                            @break
                        @case('facebook')
                            Yalnız yönettiğiniz sayfalar okunabilir. Sayfa anahtarı (page access token) ya da sayfaları yöneten hesabın kullanıcı anahtarını girin.
                            @break
                        @case('tiktok')
                            Yalnız izin veren hesabın videoları okunabilir. TikTok geliştirici uygulamanızda Login Kit ve Display API (video.list) açık olmalı; yönlendirme adresi: <code>{{ route('reels.tiktok.callback') }}</code>
                            @break
                        @case('x')
                            X API ücretlidir: okunan her gönderi hesabınızdaki krediden düşer. İlk çekimde en çok 20, sonra yalnız yeni gönderiler okunur.
                            @break
                    @endswitch
                </div>
            </div>
            @foreach ($this->sources() as $source)
                <div class="ra-satir" wire:key="kaynak-{{ $source->id }}">
                    <div class="ra-bilgi">
                        <strong>{{ $source->handle }}</strong>
                        <small>{{ \App\Support\ReelLink::PLATFORMS[$source->platform] }} · {{ $source->reels_count }} reels · {{ $source->last_fetched_at ? 'Son kontrol: '.$source->last_fetched_at->timezone('Europe/Istanbul')->format('d.m.Y H:i') : 'Henüz kontrol edilmedi' }}</small>
                        @if ($source->last_error)<p class="ra-hata">{{ $source->last_error }}</p>@endif
                    </div>
                    <span @class(['ra-rozet', 'kapali' => ! $source->is_active])>{{ $source->is_active ? 'Etkin' : 'Duraklatıldı' }}</span>
                    <div class="ra-eylem">
                        @if ($source->platform === 'tiktok')
                            <x-filament::button size="sm" :color="$source->needsTikTokLogin() ? 'primary' : 'gray'" tag="a" href="{{ route('reels.tiktok.connect', $source) }}">{{ $source->needsTikTokLogin() ? 'TikTok hesabını bağla' : 'Yeniden bağla' }}</x-filament::button>
                        @endif
                        <x-filament::button size="sm" color="gray" wire:click="refreshSource({{ $source->id }})" wire:loading.attr="disabled">Şimdi çek</x-filament::button>
                        <x-filament::button size="sm" color="gray" wire:click="toggleSource({{ $source->id }})">{{ $source->is_active ? 'Duraklat' : 'Etkinleştir' }}</x-filament::button>
                        <x-filament::button size="sm" color="danger" wire:click="deleteSource({{ $source->id }})" wire:confirm="Kanal ve ondan gelen {{ $source->reels_count }} reels kalıcı olarak silinecek. Emin misiniz?">Sil</x-filament::button>
                    </div>
                    <form class="ra-anahtar" wire:submit="saveProfile({{ $source->id }})">
                        <label><span>Ografi profili</span><input type="text" wire:model="sourceProfiles.{{ $source->id }}" maxlength="100" autocomplete="off" placeholder="@kullaniciadi"></label>
                        <x-filament::button size="sm" color="gray" type="submit">Profili kaydet</x-filament::button>
                    </form>
                    @error('sourceProfiles.'.$source->id)<p class="ra-hata">{{ $message }}</p>@enderror
                    @if ($source->platform === 'youtube' && $source->last_error && blank($source->external_id))
                        <form class="ra-anahtar" wire:submit="saveChannelId({{ $source->id }})">
                            <label><span>Kanal kimliği</span><input type="text" wire:model="channelIds.{{ $source->id }}" maxlength="200" autocomplete="off" placeholder="UC…"></label>
                            <x-filament::button size="sm" color="gray" type="submit">Kaydet</x-filament::button>
                        </form>
                        @error('channelIds.'.$source->id)<p class="ra-hata">{{ $message }}</p>@enderror
                    @endif
                    @if ($source->last_error && in_array($source->platform, ['youtube', 'instagram', 'facebook', 'x'], true))
                        <form class="ra-anahtar" wire:submit="saveToken({{ $source->id }})">
                            <label><span>{{ $source->platform === 'youtube' ? 'YouTube API anahtarı' : 'Yeni erişim anahtarı' }}</span><input type="password" wire:model="newTokens.{{ $source->id }}" maxlength="2000" autocomplete="off"></label>
                            <x-filament::button size="sm" color="gray" type="submit">Kaydet</x-filament::button>
                        </form>
                        @error('newTokens.'.$source->id)<p class="ra-hata">{{ $message }}</p>@enderror
                    @endif
                </div>
            @endforeach
        </section>

        <section class="ra-kart">
            <header class="ra-bas">
                <h3>Eklenen reels</h3>
                <p>Sitede paylaşılan videolu yazılar burada listelenmez; onlar Reels akışına kendiliğinden girer.</p>
            </header>
            @php($list = $this->reels())
            @forelse ($list as $reel)
                <div class="ra-satir" wire:key="reel-{{ $reel->id }}">
                    @if ($reel->thumbnail_url)<img src="{{ $reel->thumbnail_url }}" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.visibility='hidden'">@else<span class="ra-bosluk"></span>@endif
                    <div class="ra-bilgi">
                        <strong>{{ $reel->title ?: 'Başlıksız video' }}</strong>
                        <small>{{ \App\Support\ReelLink::PLATFORMS[$reel->platform] ?? $reel->platform }}{{ $reel->author_name ? ' · '.$reel->author_name : '' }} · {{ $reel->source ? 'Otomatik' : 'Elle eklendi' }} · {{ $reel->published_at?->timezone('Europe/Istanbul')->format('d.m.Y H:i') }}</small>
                    </div>
                    <span @class(['ra-rozet', 'kapali' => ! $reel->is_active])>{{ $reel->is_active ? 'Yayında' : 'Gizli' }}</span>
                    <div class="ra-eylem">
                        <x-filament::button size="sm" color="gray" tag="a" href="{{ route('reels.index', ['r' => 'reel-'.$reel->id]) }}" target="_blank">Aç</x-filament::button>
                        <x-filament::button size="sm" color="gray" wire:click="toggleReel({{ $reel->id }})">{{ $reel->is_active ? 'Gizle' : 'Yayınla' }}</x-filament::button>
                        @unless ($reel->reel_source_id)<x-filament::button size="sm" color="danger" wire:click="deleteReel({{ $reel->id }})" wire:confirm="Bu reels kalıcı olarak silinecek. Emin misiniz?">Sil</x-filament::button>@endunless
                    </div>
                </div>
            @empty
                <p class="ra-yok">Henüz reels eklenmedi.</p>
            @endforelse
            @if ($list->hasPages())<div class="ra-sayfa"><x-filament::pagination :paginator="$list" /></div>@endif
        </section>
        @endunless
    </div>
</x-filament-panels::page>
