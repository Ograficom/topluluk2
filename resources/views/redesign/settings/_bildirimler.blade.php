{{-- Ayarlar > Bildirimler: hangi olayın sitede, e-postayla ve tarayıcıda bildirileceği (SettingsController@updatePreferences,
     bildirim tablosu kipi). Saat dilimi ve 18+ seçimi değişmeden gizli alanlarla gider; sitenin denetleyicisi ikisini de bekler. --}}
@php
    $r6Kanallar = ['stream' => ['Sitede', 'Bildirimler panelinde ve sayfasında'], 'email' => ['E-posta', 'E-posta adresine gelen mektuplar'], 'push' => ['Tarayıcı', 'Site kapalıyken de bu cihaza gelir']];
    $r6Turler = [
        'replies' => ['Yanıtlar', 'Yazına yorum ya da yorumuna yanıt geldiğinde'],
        'mentions' => ['Bahsedilmeler', 'Biri seni bir yazıda ya da yorumda andığında'],
        'likes' => ['Tepkiler', 'Yazına ya da yorumuna tepki verildiğinde'],
        'followers' => ['Yeni takipçiler', 'Biri seni takip etmeye başladığında'],
        'posts' => ['Yeni yazılar', 'Takip ettiğin yazarlar ve abone olduğun kanallar yazdığında'],
        'messages' => ['Mesajlar', 'Yeni bir mesaj geldiğinde'],
        'announcements' => ['Duyurular', 'Ografi ekibinin duyuruları'],
        'security' => ['Güvenlik', 'Şifre, e-posta ve giriş değişiklikleri'],
    ];
    $r6Tercih = old('notification_preferences', $notificationPreferences);
@endphp
@include('settings._durum')
<section class="kart bolum-k ayar-b">
    @include('settings._bas', ['baslik' => 'Bildirimler', 'aciklama' => 'Neyin, nerede bildirileceğini seç.'])
    <form method="POST" action="{{ route('settings.preferences.update') }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="timezone" value="{{ $user->timezone ?: config('app.timezone') }}">
        <input type="hidden" name="show_adult_content" value="{{ $user->show_adult_content ? 1 : 0 }}">

        <div class="alan">
            <span class="seg" role="tablist" aria-label="Bildirim yeri">
                @foreach ($r6Kanallar as $r6Kanal => [$r6Ad, $r6Aciklama])
                    <a href="#bildirim-{{ $r6Kanal }}" role="tab" id="sekme-{{ $r6Kanal }}" aria-controls="bildirim-{{ $r6Kanal }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" @class(['aktif' => $loop->first]) data-r6-bsekme="{{ $r6Kanal }}">{{ $r6Ad }}</a>
                @endforeach
            </span>
        </div>

        @foreach ($r6Kanallar as $r6Kanal => [$r6Ad, $r6Aciklama])
            <div class="bildirim-p" id="bildirim-{{ $r6Kanal }}" role="tabpanel" aria-labelledby="sekme-{{ $r6Kanal }}" data-r6-bpanel="{{ $r6Kanal }}" @unless ($loop->first) hidden @endunless>
                <p class="ipucu bildirim-not">{{ $r6Aciklama }}</p>
                @foreach ($r6Turler as $r6Tur => [$r6TurAd, $r6TurAciklama])
                    <input type="hidden" name="notification_preferences[{{ $r6Kanal }}][{{ $r6Tur }}]" value="0">
                    <label class="anah">
                        <div class="g"><b>{{ $r6TurAd }}</b><span>{{ $r6TurAciklama }}</span></div>
                        <input type="checkbox" name="notification_preferences[{{ $r6Kanal }}][{{ $r6Tur }}]" value="1" @checked(filter_var($r6Tercih[$r6Kanal][$r6Tur] ?? ($r6Kanal === 'push'), FILTER_VALIDATE_BOOLEAN))>
                        <i class="anahtar"></i>
                    </label>
                @endforeach
                @if ($r6Kanal === 'push')
                    <div class="kisa-b">
                        <x-redesign.icon name="bell-ring" />
                        <div class="g"><b>Bu cihaz</b><span data-browser-notification-status>Tarayıcı bildirimleri denetleniyor…</span></div>
                        <button class="gri" type="button" data-enable-browser-notifications data-vapid-public-key="{{ $vapidPublicKey }}" data-subscription-url="{{ route('notifications.push-subscriptions.store') }}">Tarayıcı bildirimlerini aç</button>
                    </div>
                @endif
            </div>
        @endforeach

        <div class="dug-sira"><button class="mavi b" type="submit">Kaydet</button></div>
    </form>
</section>
