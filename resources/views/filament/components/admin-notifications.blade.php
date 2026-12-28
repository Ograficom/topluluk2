<div wire:poll.30s x-data="{ acik: false, menu: false, kapat() { this.acik = this.menu = false } }" x-on:keydown.escape.window="kapat()">
    <button type="button" class="og-dug" x-ref="zil" x-on:click="acik = ! acik; menu = false" x-bind:aria-expanded="acik ? 'true' : 'false'"
        title="Bildirimler" aria-label="{{ $unread ? 'Bildirimler, '.$unread.' okunmamış' : 'Bildirimler' }}">
        <x-filament::icon icon="heroicon-o-bell" />
        @if ($unread)<i aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</i>@endif
    </button>
    <template x-teleport="body">
        <section class="og-bild" x-cloak x-show="acik" x-on:click.outside="$refs.zil.contains($event.target) || kapat()" aria-label="Bildirimler">
            <div class="og-bild-bas">
                <b>Bildirimler @if ($unread)<small>{{ $unread }} yeni</small>@endif</b>
                <button type="button" class="og-dug" x-on:click="menu = ! menu" x-bind:aria-expanded="menu ? 'true' : 'false'" aria-label="Bildirim seçenekleri"><x-redesign.icon name="ellipsis" /></button>
                <button type="button" class="og-dug" x-on:click="kapat()" aria-label="Bildirimleri kapat"><x-redesign.icon name="x" /></button>
                <div class="og-bild-menu" x-show="menu" x-on:click="menu = false">
                    @if ($unread)<button type="button" wire:click="markAllNotificationsAsRead"><x-redesign.icon name="check-check" />Tümünü okundu say</button>@endif
                    <a href="{{ \App\Filament\Pages\NotificationManagement::getUrl(panel: 'admin') }}"><x-redesign.icon name="settings" />Bildirim ayarları</a>
                    @if ($rows->isNotEmpty())<button type="button" class="kirmizi" wire:click="clearNotifications" wire:confirm="Bütün bildirimler kalıcı olarak silinsin mi?"><x-redesign.icon name="trash-2" />Hepsini sil</button>@endif
                </div>
            </div>
            <div class="og-bild-liste">
                @forelse ($rows as $row)
                    <div @class(['og-bild-satir', 'yeni' => $row['unread']]) wire:key="bildirim-{{ $row['id'] }}">
                        <a href="{{ route('notifications.open', $row['id']) }}">
                            <x-redesign.icon :name="$row['icon']" />
                            <span><b>{{ $row['title'] }}</b>{{ $row['body'] }}<time datetime="{{ $row['date']?->toIso8601String() }}">{{ $row['date']?->diffForHumans() }}</time></span>
                        </a>
                        <button type="button" wire:click="removeNotification('{{ $row['id'] }}')" title="Sil" aria-label="Bildirimi sil"><x-redesign.icon name="x" /></button>
                    </div>
                @empty
                    <div class="og-bild-bos"><i aria-hidden="true">😊</i><b>Henüz bildirim yok.</b><span>Yeni yorum, şikayet ve başvurular burada görünür.</span></div>
                @endforelse
            </div>
        </section>
    </template>
</div>
